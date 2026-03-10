<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PharmacyDispensation;
use App\Models\Bill;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Carbon\Carbon;

class PharmacyController extends Controller
{
    /**
     * Display the Pharmacy Dashboard.
     * Includes Inventory, Patient Queue, Financial Stats, and Top Movers.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        // 1. Inventory Logic (with Search)
        $inventory = InventoryItem::with('service')
            ->when($search, function($q, $search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%")
                  ->orWhere('batch_number', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // 2. Patient Queue (Pending Prescriptions for Registered Patients)
        $patientQueue = Order::with(['patient', 'items.service'])
            ->where('status', 'Pending')
            ->whereHas('items', function($q) {
                // Only fetch orders containing Pharmacy items
                $q->whereHas('service', fn($s) => $s->where('department', 'Pharmacy'))
                  ->where('status', '!=', 'Dispensed');
            })
            ->latest()
            ->get()
            ->map(function($order) {
                 return [
                    'order_id' => $order->id,
                    'patient' => $order->patient,
                    'wait_time' => $order->created_at->diffForHumans(),
                    // Filter items to show only non-dispensed pharmacy items
                    'items' => $order->items->filter(function($item) {
                        return $item->service && $item->service->department === 'Pharmacy' && $item->status !== 'Dispensed';
                    })->values()
                 ];
            })
            // Remove orders that ended up having 0 items after filtering
            ->filter(fn($o) => count($o['items']) > 0)
            ->values();

        // 3. Financial Dashboard Stats (Live Data for Today)
        $today = Carbon::today();

        // Total Revenue Today (Specific to Pharmacy Department)
        $dailyRevenue = Payment::whereDate('created_at', $today)
            ->where('department', 'Pharmacy')
            ->sum('amount');

        // Top Selling Items (Aggregation for "Top Movers" Widget)
        $topSelling = PharmacyDispensation::whereDate('created_at', $today)
            ->select('inventory_item_id', DB::raw('sum(quantity_dispensed) as total_qty'))
            ->groupBy('inventory_item_id')
            ->with('inventoryItem')
            ->orderByDesc('total_qty')
            ->take(5)
            ->get();

        // General Counters
        $stats = [
            'dispensed_today' => PharmacyDispensation::whereDate('created_at', $today)->count(),
            'daily_revenue' => $dailyRevenue,
            'low_stock' => InventoryItem::whereColumn('quantity_in_stock', '<=', 'reorder_level')->count(),
            'expired' => InventoryItem::where('expiry_date', '<', now())->count(),
        ];

        return Inertia::render('Pharmacy/Index', [
            'inventory' => $inventory,
            'patientQueue' => $patientQueue,
            'stats' => $stats,
            'topSelling' => $topSelling,
            'filters' => $request->only(['search'])
        ]);
    }

    /**
     * Handle OTC / Direct Walk-in Sale (Point of Sale Transaction).
     * This performs a full lifecycle transaction:
     * Order -> Bill -> Payment -> Dispense -> Stock Deduction
     */
    public function storeDirectSale(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'nullable|string',
            'payment_method' => 'required|string|in:Cash,Card,Mobile,Mobile Money',
            'cart' => 'required|array|min:1',
            'cart.*.service_id' => 'required|exists:services,id',
            'cart.*.price' => 'nullable|numeric',
            'cart.*.quantity' => 'required|integer|min:1',
            'cart.*.dosage' => 'nullable|string', // Instructions/Indications
        ]);

        return DB::transaction(function () use ($validated) {
            $totalAmount = 0;

            // 1. Create a "Shadow Order" for clinical history (Guest)
            $order = Order::create([
                'patient_id' => null, // Guest / Walk-in
                'clinician_id' => auth()->id(), // Pharmacist records the sale
                'order_date' => now(),
                'status' => 'Completed', // Instantly completed
                'notes' => 'OTC POS Sale: ' . ($validated['customer_name'] ?? 'Guest'),
            ]);

            // 2. Create the Bill Header
            $bill = Bill::create([
                'patient_id' => null,
                'guest_name' => $validated['customer_name'] ?? 'Walk-in Customer',
                'status' => 'Paid', // Instantly paid
                'created_by_user_id' => auth()->id()
            ]);

            // 3. Process Cart Items
            foreach ($validated['cart'] as $item) {
                // Auto-pick Batch (FIFO)
                $invItem = InventoryItem::with('service')
                    ->where('service_id', $item['service_id'])
                    ->where('quantity_in_stock', '>', 0)
                    ->orderBy('expiry_date', 'asc')
                    ->lockForUpdate()
                    ->first();

                if (!$invItem || $invItem->quantity_in_stock < $item['quantity']) {
                    throw new \Exception("Insufficient stock for Service ID: {$item['service_id']}");
                }

                // Pricing Logic: Use Master Service Price, or calculate markup on the fly if needed
                // Here we assume the Master Service has the selling price.
                $unitPrice = $invItem->service ? $invItem->service->price : ($invItem->unit_cost * 1.5);
                $lineTotal = $unitPrice * $item['quantity'];
                $totalAmount += $lineTotal;

                // A. Add to Clinical Order
                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'service_id' => $invItem->service_id,
                    'quantity' => $item['quantity'],
                    'status' => 'Dispensed',
                    'cost' => $lineTotal, // This is technically revenue here
                    'dosage' => $item['dosage'] ?? 'Use as directed'
                ]);

                // B. Add to Financial Bill
                $bill->items()->create([
                    'service_id' => $invItem->service_id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $unitPrice,
                    'total_price' => $lineTotal,
                    'patient_co_pay' => $lineTotal, // 100% Patient Pay for OTC
                    'insurance_amount' => 0
                ]);

                // C. Record Physical Dispensation
                PharmacyDispensation::create([
                    'order_item_id' => $orderItem->id,
                    'inventory_item_id' => $invItem->id,
                    'quantity_dispensed' => $item['quantity'],
                    'dispensed_by_user_id' => auth()->id(),
                    'verified_at' => now(),
                ]);

                // D. Deduct Stock
                $invItem->decrement('quantity_in_stock', $item['quantity']);
            }

            // 4. Finalize Bill Totals
            $bill->update([
                'total_amount' => $totalAmount,
                'paid_amount' => $totalAmount,
                'status' => 'Paid'
            ]);

            // 5. Record the Payment (Cashiering)
            Payment::create([
                'bill_id' => $bill->id,
                'amount' => $totalAmount,
                'method' => $validated['payment_method'],
                'department' => 'Pharmacy',
                'recorded_by' => auth()->id(),
                'transaction_ref' => 'POS-' . strtoupper(uniqid())
            ]);

            return redirect()->back()->with('success', 'Sale completed successfully. Receipt printing...')
                             ->with('receipt', [
                                 'customer' => $validated['customer_name'] ?? 'Guest',
                                 'date' => now()->format('Y-m-d H:i:s'),
                                 'id' => 'POS-' . rand(1000, 9999),
                                 'items' => array_map(function($item) {
                                     // Just fetching some basic names back for the receipt
                                     $service = \App\Models\Service::find($item['service_id']);
                                     return [
                                         'id' => $item['service_id'],
                                         'name' => $service ? $service->name : 'Unknown Item',
                                         'price' => $item['price'] ?? 0,
                                         'quantity' => $item['quantity'],
                                         'dosage' => $item['dosage'] ?? ''
                                     ];
                                 }, $validated['cart']),
                                 'total' => $totalAmount,
                                 'method' => $validated['payment_method']
                             ]);
        });
    }

    /**
     * API: Get available batches for a specific drug (Service).
     * Used by the Frontend "Dispense Modal" to populate the dropdown.
     */
    public function getBatches($serviceId)
    {
        return InventoryItem::where('service_id', $serviceId)
            ->where('quantity_in_stock', '>', 0)
            ->orderBy('expiry_date', 'asc') // FEFO (First Expired, First Out)
            ->select('id', 'batch_number', 'expiry_date', 'quantity_in_stock', 'brand', 'unit_cost')
            ->get();
    }
}
