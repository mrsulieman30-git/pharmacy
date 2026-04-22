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
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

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

        // 4. Pharmacy Financial Performance (Sales Per Medicine)
        $medicineSales = \App\Models\BillItem::whereHas('bill', function($q) {
                $q->where('department', 'Pharmacy');
            })
            ->select('service_id', 
                DB::raw('SUM(quantity) as units_sold'), 
                DB::raw('SUM(total_price) as total_revenue')
            )
            ->with(['service' => function($q) {
                $q->withCount(['inventoryItems as total_stock' => function($sq) {
                    $sq->select(DB::raw('SUM(quantity_in_stock)'));
                }]);
            }])
            ->groupBy('service_id')
            ->orderBy('total_revenue', 'desc')
            ->get()
            ->map(function($sale) {
                 return [
                    'id' => $sale->service_id,
                    'name' => $sale->service->name ?? 'Unknown',
                    'category' => $sale->service->category ?? 'General',
                    'units_sold' => $sale->units_sold,
                    'revenue' => $sale->total_revenue,
                    'current_stock' => $sale->service->total_stock ?? 0,
                    'status' => ($sale->service->total_stock ?? 0) > 10 ? 'Good' : (($sale->service->total_stock ?? 0) > 0 ? 'Low' : 'Out of Stock')
                 ];
            });

        // 5. Billing History (Patient-Specific Receipts)
        $billingHistory = Bill::with(['patient', 'items.service'])
            ->where('department', 'Pharmacy')
            ->orderBy('created_at', 'desc')
            ->take(50)
            ->get()
            ->map(function ($bill) {
                return [
                    'id' => $bill->id,
                    'patient_name' => $bill->patient ? $bill->patient->full_name : $bill->guest_name,
                    'patient_id' => $bill->patient_id,
                    'date' => $bill->created_at->format('Y-m-d H:i:s'),
                    'total_amount' => $bill->total_amount,
                    'discount_amount' => $bill->discount_amount,
                    'paid_amount' => $bill->paid_amount,
                    'status' => $bill->status,
                    'items' => $bill->items->map(function ($item) {
                        return [
                            'id' => $item->service_id,
                            'name' => $item->service ? $item->service->name : 'Unknown Item',
                            'quantity' => $item->quantity,
                            'total' => $item->total_price,
                        ];
                    })
                ];
            })->groupBy('patient_name');

        return Inertia::render('Pharmacy/Index', [
            'inventory' => $inventory,
            'patientQueue' => $patientQueue,
            'billingHistory' => $billingHistory,
            'medicineSales' => $medicineSales,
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
            'payment_method' => 'required|string|in:Cash,Card,Mobile Money,Insurance,Split',
            'split_payments' => 'nullable|array', // if payment_method is Split
            'split_payments.*.method' => 'required_with:split_payments|string',
            'split_payments.*.amount' => 'required_with:split_payments|numeric',
            'cart' => 'required|array|min:1',
            'cart.*.inventory_item_id' => 'required|exists:inventory_items,id',
            'cart.*.service_id' => 'nullable|exists:services,id',
            'cart.*.price' => 'nullable|numeric',
            'cart.*.quantity' => 'required|integer|min:1',
            'cart.*.dosage' => 'nullable|string', // Instructions/Indications
            'cart.*.frequency' => 'nullable|integer|min:1',
            'cart.*.duration' => 'nullable|integer|min:1',
            'apply_loyalty' => 'nullable|boolean',
            'patient_id' => 'nullable|exists:patients,id',
            'coupon_code' => 'nullable|string'
        ]);

        // Pre-check aggregate availability for each item/service to avoid mid-transaction failures.
        $aggregates = [];
        foreach ($validated['cart'] as $c) {
            $key = $c['service_id'] ? 's' . $c['service_id'] : 'i' . $c['inventory_item_id'];
            $aggregates[$key] = ($aggregates[$key] ?? 0) + intval($c['quantity']);
        }

        foreach ($aggregates as $key => $requiredQty) {
            if (str_starts_with($key, 's')) {
                $serviceId = substr($key, 1);
                $available = InventoryItem::where('service_id', $serviceId)->sum('quantity_in_stock');
            } else {
                $itemId = substr($key, 1);
                $available = InventoryItem::where('id', $itemId)->sum('quantity_in_stock');
            }

            if ($available < $requiredQty) {
                return response()->json(["message" => "Insufficient stock for an item in cart"], 422);
            }
        }

        try {
            return DB::transaction(function () use ($validated) {
                $totalAmount = 0;
                $loyaltyDiscount = 0;
                $patient = null;

                if (!empty($validated['patient_id'])) {
                    $patient = \App\Models\Patient::find($validated['patient_id']);
                }

            // 1. Create a "Shadow Order" for clinical history
            $order = Order::create([
                'patient_id' => $validated['patient_id'] ?? null,
                'clinician_id' => Auth::id(), // Pharmacist records the sale
                'order_date' => now(),
                'status' => 'Completed', // Instantly completed
                'notes' => 'OTC POS Sale: ' . ($patient ? $patient->full_name : ($validated['customer_name'] ?? 'Guest')),
            ]);

            // 2. Create the Bill Header
            $bill = Bill::create([
                'patient_id' => $validated['patient_id'] ?? null,
                'guest_name' => $patient ? $patient->full_name : ($validated['customer_name'] ?? 'Walk-in Customer'),
                'status' => 'Paid', // Instantly paid
                'created_by_user_id' => Auth::id()
            ]);

            $receiptItems = [];

            // 3. Process Cart Items
            foreach ($validated['cart'] as $item) {
                // Auto-pick Batch (FIFO)
                $invItemQuery = InventoryItem::with('service')
                    ->where('quantity_in_stock', '>', 0)
                    ->lockForUpdate();

                if (!empty($item['service_id'])) {
                    $invItemQuery->where('service_id', $item['service_id'])
                                ->orderBy('expiry_date', 'asc');
                } else {
                    $invItemQuery->where('id', $item['inventory_item_id']);
                }

                $invItem = $invItemQuery->first();

                if (!$invItem || $invItem->quantity_in_stock < $item['quantity']) {
                    return response()->json(["message" => "Insufficient stock for product in cart"], 422);
                }

                // Pricing Logic: Use Master Service Price, or calculate markup on the fly if needed
                // Here we assume the Master Service has the selling price.
                $unitPrice = $invItem->service ? $invItem->service->price : ($invItem->unit_cost * 1.5);
                $lineTotal = $unitPrice * $item['quantity'];
                $totalAmount += $lineTotal;

                // A. Add to Clinical Order
                $dosageParts = [];
                if (!empty($item['dosage'])) {
                    $dosageParts[] = $item['dosage'];
                }
                if (!empty($item['frequency'])) {
                    $dosageParts[] = $item['frequency'] . 'x/day';
                }
                if (!empty($item['duration'])) {
                    $dosageParts[] = $item['duration'] . 'd';
                }
                $dosageText = trim(implode(' ', $dosageParts));

                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'service_id' => $invItem->service_id, // can be null
                    'item_name' => $invItem->service_id ? null : $item['name'],
                    'quantity' => $item['quantity'],
                    'status' => 'Dispensed',
                    'price' => $unitPrice,
                    'dosage' => $dosageText ?: 'Use as directed'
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

                // Pre-dispense logic: POS safeguards
                if ($invItem->service && $invItem->service->is_controlled_substance) {
                    if (!$patient && empty($validated['customer_name'])) {
                        throw new \Exception('Controlled substances require a registered patient or valid ID verification (customer name).');
                    }
                }

                if ($invItem->service && $invItem->service->requires_prescription) {
                    // Logic to enforce prescription validation could go here
                }

                // C. Record Physical Dispensation
                PharmacyDispensation::create([
                    'order_item_id' => $orderItem->id,
                    'inventory_item_id' => $invItem->id,
                    'quantity_dispensed' => $item['quantity'],
                    'dispensed_by_user_id' => Auth::id(),
                    'verified_at' => now(),
                    'batch_number_dispensed' => $invItem->batch_number,
                    'expiry_date_dispensed' => $invItem->expiry_date,
                    'dispense_type' => 'Retail POS'
                ]);

                // D. Deduct Stock
                $invItem->decrement('quantity_in_stock', $item['quantity']);

                // Prepare receipt line using the actual unit price used above
                $receiptItems[] = [
                    'id' => $invItem->service_id,
                    'name' => $invItem->service?->name ?? 'Unknown Item',
                    'quantity' => $item['quantity'],
                    'unit_price' => $unitPrice,
                    'line_total' => $unitPrice * $item['quantity'],
                    'dosage' => $item['dosage'] ?? '',
                    'frequency' => $item['frequency'] ?? null,
                    'duration' => $item['duration'] ?? null,
                ];
            }

            // Apply Loyalty points logic
            if ($patient && ($validated['apply_loyalty'] ?? false) && $patient->loyalty_points > 0) {
                // 1 point = 0.1 currency unit
                $maxDiscount = $patient->loyalty_points * 0.1;
                $loyaltyDiscount = min($maxDiscount, $totalAmount * 0.5); // Max 50% off

                $pointsUsed = intval($loyaltyDiscount / 0.1);
                $patient->decrement('loyalty_points', $pointsUsed);
            }

            // Coupon Logic (Placeholder)
            $couponDiscount = 0;
            if (!empty($validated['coupon_code'])) {
                if ($validated['coupon_code'] === 'HEALTH10') {
                    $couponDiscount = $totalAmount * 0.1;
                }
            }

            $finalAmount = max(0, $totalAmount - $loyaltyDiscount - $couponDiscount);

            // 4. Finalize Bill Totals
            $bill->update([
                'total_amount' => $totalAmount,
                'discount_amount' => $loyaltyDiscount + $couponDiscount,
                'paid_amount' => $finalAmount,
                'status' => 'Paid'
            ]);

            // Award points for this purchase
            if ($patient) {
                // 1 point for every 10 currency unit spent
                $pointsEarned = intval($finalAmount / 10);
                $patient->increment('loyalty_points', $pointsEarned);
            }

            // 5. Record the Payment (Cashiering)
            if ($validated['payment_method'] === 'Split' && !empty($validated['split_payments'])) {
                $splitTotal = array_sum(array_column($validated['split_payments'], 'amount'));
                if (round($splitTotal, 2) != round($finalAmount, 2)) {
                    throw new \Exception('Split payments total does not match the final amount.');
                }
                foreach ($validated['split_payments'] as $split) {
                    if ($split['amount'] > 0) {
                        Payment::create([
                            'bill_id' => $bill->id,
                            'amount' => $split['amount'],
                            'method' => $split['method'],
                            'department' => 'Pharmacy',
                            'recorded_by' => Auth::id(),
                            'transaction_ref' => 'POS-SPLIT-' . strtoupper(uniqid())
                        ]);
                    }
                }
            } else {
                Payment::create([
                    'bill_id' => $bill->id,
                    'amount' => $finalAmount,
                    'method' => $validated['payment_method'],
                    'department' => 'Pharmacy',
                    'recorded_by' => Auth::id(),
                    'transaction_ref' => 'POS-' . strtoupper(uniqid())
                ]);
            }

            $responsePayload = [
                'message' => 'Sale completed successfully',
                'receipt' => [
                    'customer' => $patient ? $patient->full_name : ($validated['customer_name'] ?? 'Guest'),
                    'patient_id' => $patient ? $patient->id : null,
                    'date' => now()->format('Y-m-d H:i:s'),
                    'id' => 'POS-' . strtoupper(uniqid()),
                    'department' => 'Pharmacy Department',
                    'items' => $receiptItems,
                    'subtotal' => $totalAmount,
                    'discount' => $loyaltyDiscount + $couponDiscount,
                    'total' => $finalAmount,
                    'method' => $validated['payment_method'],
                    'loyalty_earned' => $pointsEarned ?? 0,
                ]
            ];

            // If this was an Inertia request, return an Inertia location so the Inertia client
            // receives a valid Inertia response instead of plain JSON.
            if (request()->header('X-Inertia')) {
                return Inertia::location(route('pharmacy.index'));
            }

            // Non-Inertia clients can receive JSON (API or direct AJAX)
            return response()->json($responsePayload, 200);
            });
        } catch (\Exception $e) {
            return response()->json(['message' => 'Transaction failed: ' . $e->getMessage()], 422);
        }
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
