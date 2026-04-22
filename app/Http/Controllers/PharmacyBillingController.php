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

        try {
            return DB::transaction(function () use ($validated) {
                $totalAmount = 0;
                $itemsProcessed = [];

                $order = Order::findOrFail($validated['order_id']);

                $bill = Bill::create([
                    'patient_id' => $order->patient_id,
                    'appointment_id' => $order->appointment_id,
                    'department' => 'Pharmacy',
                    'status' => 'Paid',
                    'created_by_user_id' => Auth::id(),
                    'discount_amount' => $validated['discount'] ?? 0,
                    'discount_reason' => ($validated['discount'] > 0) ? 'Pharmacy Adjustment' : null
                ]);

                foreach ($validated['items'] as $index => $itemData) {
                    $inventoryItem = InventoryItem::with('service')->lockForUpdate()->find($itemData['inventory_item_id']);

                    $availableStock = $inventoryItem->quantity_in_stock;

                    // 1. Total Out of Stock Check
                    if ($availableStock <= 0) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            "items.{$index}.quantity" => "{$inventoryItem->name} (Batch: {$inventoryItem->batch_number}) is completely out of stock."
                        ]);
                    }

                    // 2. Auto-Adjust Quantity if requested exceeds available
                    $dispenseQty = min($itemData['quantity'], $availableStock);

                    // Calculate Line Cost
                    $unitPrice = $inventoryItem->service ? $inventoryItem->service->price : 0;
                    $lineTotal = $unitPrice * $dispenseQty;
                    $totalAmount += $lineTotal;

                    // A. Add Item to Bill
                    $bill->items()->create([
                        'service_id' => $inventoryItem->service_id,
                        'quantity' => $dispenseQty,
                        'unit_price' => $unitPrice,
                        'total_price' => $lineTotal,
                        'patient_co_pay' => $lineTotal,
                        'insurance_amount' => 0
                    ]);

                    // B. Deduct Physical Stock
                    $inventoryItem->decrement('quantity_in_stock', $dispenseQty);

                    // C. Update the Clinical Order Status
                    $orderItem = OrderItem::find($itemData['order_item_id']);
                    $orderItem->update([
                        'status' => 'Dispensed',
                        'quantity' => $dispenseQty
                    ]);

                    // D. Create Dispensation Record
                    PharmacyDispensation::create([
                        'order_item_id' => $orderItem->id,
                        'inventory_item_id' => $inventoryItem->id,
                        'quantity_dispensed' => $dispenseQty,
                        'dispensed_by_user_id' => Auth::id(),
                        'verified_at' => now(),
                    ]);

                    $itemsProcessed[] = [
                        'name' => $inventoryItem->name,
                        'brand' => $inventoryItem->brand,
                        'qty' => $dispenseQty,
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

                return redirect()->route('pharmacy.index')->with('receipt', [
                    'bill_id' => $bill->id,
                    'patient' => $order->patient->first_name . ' ' . $order->patient->last_name,
                    'items' => $itemsProcessed,
                    'total' => $bill->paid_amount,
                    'date' => now()->toDateTimeString(),
                    'method' => $validated['payment_method']
                ]);
            });
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Pharmacy transaction failed: ' . $e->getMessage()]);
        }
    }
}
