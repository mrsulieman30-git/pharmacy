<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PharmacyDispensation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class PharmacyBillingController extends Controller
{
    /**
     * Show the Billing/Dispensing Screen for a specific Patient Order.
     * This allows the pharmacist to select specific batches for the requested items.
     */
    public function create($orderId)
    {
        // Fetch order with patient and items
        // Eager load inventory items (batches) for the dropdown selection
        $order = Order::with(['patient', 'items.service', 'items.service.inventoryItems' => function($q) {
            $q->where('quantity_in_stock', '>', 0)
              ->orderBy('expiry_date', 'asc'); // FEFO: First Expired First Out
        }])->findOrFail($orderId);

        // Filter: Show only 'Pharmacy' items that haven't been dispensed yet
        // This prevents double-dispensing if the user refreshes or if items were split
        $pharmacyItems = $order->items->filter(function($item) {
            return $item->service
                && $item->service->department === 'Pharmacy'
                && $item->status !== 'Dispensed';
        })->values();

        return Inertia::render('Pharmacy/Billing/Create', [
            'order' => $order,
            'items' => $pharmacyItems,
            'patient' => $order->patient
        ]);
    }

    /**
     * Process Payment & Dispense Medications.
     * 1. Validates Stock.
     * 2. Creates a Bill.
     * 3. Records Payment.
     * 4. Dispenses Stock & Updates Inventory.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'payment_method' => 'required|string|in:Cash,Card,Mobile,Insurance',
            'discount' => 'nullable|numeric|min:0',

            // The items array comes from the frontend form (Pharmacist selections)
            'items' => 'required|array|min:1',
            'items.*.order_item_id' => 'required|exists:order_items,id',
            'items.*.inventory_item_id' => 'required|exists:inventory_items,id', // The specific batch selected
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        return DB::transaction(function () use ($validated) {
            $totalAmount = 0;
            $itemsProcessed = []; // To store data for the receipt

            // 1. Create a dedicated Pharmacy Bill
            $order = Order::findOrFail($validated['order_id']);

            $bill = Bill::create([
                'patient_id' => $order->patient_id,
                'appointment_id' => $order->appointment_id,
                'department' => 'Pharmacy', // Tag as Pharmacy Bill
                'status' => 'Paid',         // Pharmacy workflow usually implies immediate payment
                'created_by_user_id' => Auth::id(),
                'discount_amount' => $validated['discount'] ?? 0,
                'discount_reason' => ($validated['discount'] > 0) ? 'Pharmacy Adjustment' : null
            ]);

            // 2. Process Each Item (Stock Check -> Bill Line -> Dispense)
            foreach ($validated['items'] as $itemData) {
                // Lock the row to prevent race conditions (two pharmacists selling last box)
                $inventoryItem = InventoryItem::with('service')->lockForUpdate()->find($itemData['inventory_item_id']);

                // Strict Stock Check
                if ($inventoryItem->quantity_in_stock < $itemData['quantity']) {
                    throw new \Exception("Insufficient stock for " . $inventoryItem->name . " (Batch: " . $inventoryItem->batch_number . ")");
                }

                // Calculate Line Cost
                // Use Master Service Price if available, otherwise fallback logic
                $unitPrice = $inventoryItem->service ? $inventoryItem->service->price : 0;
                $lineTotal = $unitPrice * $itemData['quantity'];
                $totalAmount += $lineTotal;

                // A. Add Item to Bill
                $bill->items()->create([
                    'service_id' => $inventoryItem->service_id,
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $unitPrice,
                    'total_price' => $lineTotal,
                    'patient_co_pay' => $lineTotal, // Assuming self-pay for simplicity in this flow
                    'insurance_amount' => 0
                ]);

                // B. Deduct Physical Stock
                $inventoryItem->decrement('quantity_in_stock', $itemData['quantity']);

                // C. Update the Clinical Order Status
                $orderItem = OrderItem::find($itemData['order_item_id']);
                $orderItem->update([
                    'status' => 'Dispensed',
                    // Update quantity in order item to match what was actually sold/dispensed
                    'quantity' => $itemData['quantity']
                ]);

                // D. Create Dispensation Record (Audit Trail)
                PharmacyDispensation::create([
                    'order_item_id' => $orderItem->id,
                    'inventory_item_id' => $inventoryItem->id,
                    'quantity_dispensed' => $itemData['quantity'],
                    'dispensed_by_user_id' => Auth::id(),
                    'verified_at' => now(),
                ]);

                // Add to receipt data array
                $itemsProcessed[] = [
                    'name' => $inventoryItem->name,
                    'brand' => $inventoryItem->brand,
                    'qty' => $itemData['quantity'],
                    'price' => $lineTotal,
                    'dosage' => $orderItem->dosage
                ];
            }

            // 3. Finalize Bill Totals
            $bill->update([
                'total_amount' => $totalAmount,
                'paid_amount' => max(0, $totalAmount - ($validated['discount'] ?? 0))
            ]);

            // 4. Record the Payment
            if ($bill->paid_amount > 0) {
                Payment::create([
                    'bill_id' => $bill->id,
                    'amount' => $bill->paid_amount,
                    'method' => $validated['payment_method'],
                    'department' => 'Pharmacy',
                    'recorded_by' => Auth::id(),
                    'transaction_ref' => 'PH-' . strtoupper(uniqid())
                ]);
            }

            // 5. Success! Return with Receipt Data in Flash Session
            return redirect()->route('pharmacy.index')->with('receipt', [
                'bill_id' => $bill->id,
                'patient' => $order->patient->first_name . ' ' . $order->patient->last_name,
                'items' => $itemsProcessed,
                'total' => $bill->paid_amount,
                'date' => now()->toDateTimeString(),
                'method' => $validated['payment_method']
            ]);
        });
    }
}
