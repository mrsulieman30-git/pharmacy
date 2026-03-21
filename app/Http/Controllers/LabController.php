<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Bill;
use App\Models\LabOrder;
use App\Models\LabResult;
use App\Models\LabTest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use App\Http\Controllers\LabInventoryController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class LabController extends Controller
{
    protected $labInventoryController;

    public function __construct(LabInventoryController $labInventoryController)
    {
        $this->labInventoryController = $labInventoryController;
    }

    /**
     * Display the Main Lab Dashboard (Worklist, Results, Verification).
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', LabOrder::class);

        // 1. DASHBOARD STATS
        $stats = [
            'pending'   => OrderItem::where('status', 'Pending')
                            ->whereHas('service', fn($q) => $q->where('department', 'Laboratory'))
                            ->whereHas('order', function($q) {
                                $q->whereHas('patient.admissions', function($a) {
                                    $a->where('status', 'Admitted');
                                })->orWhereHas('patient.bills', function($b) {
                                    // Ensure we are checking the specific bill for this order via appointment
                                    $b->where('status', 'Paid')
                                      ->whereColumn('bills.appointment_id', 'orders.appointment_id');
                                });
                            })
                            ->count(),
            'collected' => OrderItem::where('status', 'Sample Collected')->count(),
            'verify'    => OrderItem::where('status', 'Result Ready')->count(),
            'completed' => OrderItem::where('status', 'Completed')
                            ->whereDate('updated_at', Carbon::today())
                            ->count(),
        ];

        // 2. WORKLIST (Pending Collection)
        // Wait for payment unless IPD. So we check if the bill is paid, OR if patient is IPD (Admitted).
        $pendingOrderIds = OrderItem::where('status', 'Pending')
            ->whereHas('service', fn($q) => $q->where('department', 'Laboratory'))
            ->whereHas('order', function($q) {
                $q->whereHas('patient.admissions', function($a) {
                    $a->where('status', 'Admitted');
                })->orWhereHas('patient.bills', function($b) {
                    $b->where('status', 'Paid')
                      ->whereColumn('bills.appointment_id', 'orders.appointment_id');
                });
            })
            ->select('order_id')->distinct()->pluck('order_id');

        $worklist = Order::whereIn('id', $pendingOrderIds)
            ->with(['patient', 'items' => function($q) {
                $q->where('status', 'Pending')
                  ->whereHas('service', fn($sq) => $sq->where('department', 'Laboratory'))
                  ->with('service.labTest');
            }])
            ->latest()
            ->get()
            ->map(function ($order) {
                $tubes = [];
                foreach ($order->items as $item) {
                    $labTest = $item->service->labTest;
                    $tubeType = $labTest->tube_type ?? 'Serum (Red)';
                    $tubeColor = $labTest->tube_color ?? 'bg-red-500';

                    if (!isset($tubes[$tubeType])) {
                        $tubes[$tubeType] = [
                            'type' => $tubeType,
                            'color' => $tubeColor,
                            'tests' => [],
                            'item_ids' => []
                        ];
                    }
                    $tubes[$tubeType]['tests'][] = $item->service->name;
                    $tubes[$tubeType]['item_ids'][] = $item->id;
                }

                return [
                    'id' => $order->id,
                    'patient' => $order->patient,
                    'priority' => $order->priority ?? 'Routine',
                    'origin' => $order->origin ?? 'OPD',
                    'created_at' => $order->created_at,
                    'tubes_required' => array_values($tubes),
                ];
            });

        // 3. RESULT ENTRY
        $entryOrderIds = OrderItem::whereIn('status', ['Sample Collected', 'In-Progress'])
            ->whereHas('service', fn($q) => $q->where('department', 'Laboratory'))
            ->select('order_id')->distinct()->pluck('order_id');

        $collectedLabOrders = Order::whereIn('id', $entryOrderIds)
            ->whereHas('patient')
            ->with([
                'patient',
                'doctor',
                'items' => function($q) {
                    $q->whereIn('status', ['Sample Collected', 'In-Progress'])
                      ->whereHas('service', fn($sq) => $sq->where('department', 'Laboratory'))
                      ->with([
                          'service.labTest.tests.referenceRanges',
                          'service.labTest.referenceRanges',
                          'labResult'
                      ]);
                }
            ])
            ->latest('updated_at')
            ->get()
            ->map(function ($order) {
                $order->items = $order->items->map(function($item) {
                    $item->is_panel = $item->service->labTest->is_panel ?? false;
                    $item->components = $item->is_panel
                        ? ($item->service->labTest->tests ?? [])
                        : [$item->service->labTest];

                    $item->lab_definition = $item->service->labTest;
                    return $item;
                });
                return $order;
            });

        // 4. VERIFICATION
        $verifyOrderIds = OrderItem::where('status', 'Result Ready')
            ->select('order_id')->distinct()->pluck('order_id');

        $resultsReadyOrders = Order::whereIn('id', $verifyOrderIds)
            ->whereHas('patient')
            ->with([
                'patient',
                'items' => function($q) {
                    $q->where('status', 'Result Ready')
                      ->with(['service', 'labResults.test']);
                }
            ])
            ->latest()
            ->get()
            ->map(function ($order) {
                $pendingCount = OrderItem::where('order_id', $order->id)
                    ->whereIn('status', ['Pending', 'Sample Collected', 'In-Progress'])
                    ->whereHas('service', fn($q) => $q->where('department', 'Laboratory'))
                    ->count();

                return [
                    'id' => $order->id,
                    'patient' => $order->patient,
                    'items' => $order->items,
                    'pending_items_count' => $pendingCount,
                    'updated_at' => $order->items->max('updated_at')
                ];
            });

        // 5. HISTORY
        $historyPatients = Patient::whereHas('orders.items', function($q) {
                $q->whereIn('status', ['Completed', 'Verified', 'Printed']);
            })
            ->with(['orders' => function($q) {
                $q->latest()->limit(5)->with('items.service');
            }])
            ->paginate(15);

        return Inertia::render('Lab/Dashboard', [
            'stats' => $stats,
            'worklist' => $worklist,
            'collectedLabOrders' => $collectedLabOrders,
            'resultsReadyOrders' => $resultsReadyOrders,
            'historyPatients' => $historyPatients,
        ]);
    }

    // --- WORKFLOW ACTIONS ---

    public function createRequest(Patient $patient): Response
    {
        $this->authorize('create', LabOrder::class);

        $services = Service::where(function($q) {
                $q->where('department', 'Laboratory')
                  ->orWhere('department', 'Lab');
            })
            ->where('status', 'Active')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'price', 'category']);

        $patient->load('currentAdmission.bed');

        return Inertia::render('Lab/CreateRequest', [
            'patient' => $patient,
            'services' => $services,
        ]);
    }

    public function storeRequest(Request $request)
    {
        $this->authorize('create', LabOrder::class);

        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'service_ids' => 'required|array|min:1',
            'service_ids.*' => 'exists:services,id',
            'clinical_notes' => 'nullable|string',
            'urgency' => 'required|in:Routine,Urgent,Stat'
        ]);

        // Wrap transaction to ensure consistency
        $admission = DB::transaction(function () use ($validated) {
            $user = Auth::user();

            $admission = Admission::where('patient_id', $validated['patient_id'])
                ->where('status', 'Admitted')
                ->latest()
                ->first();

            $initialStatus = $admission ? 'Pending' : 'Pending Payment';

            $order = Order::create([
                'patient_id' => $validated['patient_id'],
                'doctor_id' => $user->id,
                'status' => 'Pending',
                'priority' => $validated['urgency'],
                'notes' => $validated['clinical_notes'] ?? 'Lab Request'
            ]);

            $bill = null;
            if (!$admission) {
                $bill = Bill::firstOrCreate(
                    ['patient_id' => $validated['patient_id'], 'status' => 'Unpaid'],
                    ['created_by_user_id' => $user->id]
                );
            }

            foreach ($validated['service_ids'] as $serviceId) {
                $service = Service::find($serviceId);

                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'service_id' => $service->id,
                    'status' => $initialStatus,
                    'cost' => $service->price,
                    'quantity' => 1
                ]);

                if ($bill) {
                    $bill->items()->create([
                        'service_id' => $service->id,
                        'amount' => $service->price,
                        'quantity' => 1
                    ]);
                    $bill->increment('total_amount', $service->price);
                }
            }

            return $admission;
        });

        if ($admission) {
            return redirect()->route('ipd.patient.dashboard', $admission->id)
                ->with('success', 'Lab request submitted (Added to IPD Bill).');
        }

        return redirect()->route('lab.index')->with('success', 'Lab request created (Waiting for Payment).');
    }

    public function bulkUpdateStatus(Request $request)
    {
        $this->authorize('update', LabOrder::class);

        $request->validate(['ids' => 'required|array', 'status' => 'required|string']);

        DB::transaction(function () use ($request) {
            $items = OrderItem::whereIn('id', $request->ids)->get();

            foreach ($items as $item) {
                // If transitioning TO Sample Collected, deduct inventory
                if ($request->status === 'Sample Collected' && $item->status !== 'Sample Collected') {
                    $labTest = $item->service->labTest ?? null;
                    if ($labTest) {
                        $linkedItems = $labTest->inventoryItems;
                        foreach ($linkedItems as $inventoryItem) {
                            $qtyUsed = (float)$inventoryItem->pivot->quantity_used;

                            // Adjust quantity if the linked item requires sub-unit calculation.
                            // i.e. we use 1 Test but the item is a Box containing 25 sub_units (tests)
                            if ($inventoryItem->sub_units > 1 && $inventoryItem->pivot->unit_used !== $inventoryItem->unit) {
                                $qtyUsed = $qtyUsed / $inventoryItem->sub_units;
                            }

                            $inventoryItem->decrement('quantity_in_stock', $qtyUsed);

                            \App\Models\LabStockTransaction::create([
                                'lab_inventory_item_id' => $inventoryItem->id,
                                'transaction_type' => 'Consumed (Test: ' . $labTest->name . ')',
                                'quantity' => -$qtyUsed,
                                'user_id' => Auth::id(),
                                'notes' => 'Auto-deducted for Order Item #' . $item->id . ' (' . $inventoryItem->pivot->quantity_used . ' ' . $inventoryItem->pivot->unit_used . ')'
                            ]);
                        }
                    }
                }
                $item->update(['status' => $request->status]);
            }
        });

        return back()->with('success', 'Status updated successfully.');
    }

    public function storeResult(Request $request, OrderItem $orderItem)
    {
        $this->authorize('update', LabOrder::class);

        $validated = $request->validate([
            'results' => 'required|array',
            'notes' => 'nullable|string'
        ]);

        DB::transaction(function () use ($validated, $orderItem) {
            $labOrder = LabOrder::firstOrCreate(
                ['order_id' => $orderItem->order_id],
                ['patient_id' => $orderItem->order->patient_id, 'lab_ref' => 'LAB-' . date('Ymd') . '-' . $orderItem->id]
            );

            $patient = $orderItem->order->patient;
            $age = $patient->date_of_birth ? Carbon::parse($patient->date_of_birth)->age : 0;

            foreach ($validated['results'] as $testId => $val) {
                $testDef = LabTest::with('referenceRanges')->find($testId);
                $flag = 'Normal';
                $rangeString = '';

                // Robust numeric check: "5.5" is numeric, "Positive" is not.
                $numVal = is_numeric($val) ? (float)$val : null;

                if ($testDef && $numVal !== null) {
                    $range = $testDef->referenceRanges
                        ->filter(fn($r) => ($r->gender === 'All' || $r->gender === $patient->gender) && $age >= $r->age_min && $age <= $r->age_max)
                        ->first();

                    if ($range) {
                        $rangeString = "{$range->range_low} - {$range->range_high}";
                        if (!is_null($range->critical_low) && $numVal <= $range->critical_low) $flag = 'Critical Low';
                        elseif (!is_null($range->critical_high) && $numVal >= $range->critical_high) $flag = 'Critical High';
                        elseif (!is_null($range->range_low) && $numVal < $range->range_low) $flag = 'Low';
                        elseif (!is_null($range->range_high) && $numVal > $range->range_high) $flag = 'High';
                    }
                }

                LabResult::updateOrCreate(
                    ['order_item_id' => $orderItem->id, 'lab_test_id' => $testId],
                    [
                        'lab_order_id' => $labOrder->id,
                        'result_value' => (string) $val,
                        'result_numeric' => $numVal,
                        'flag' => $flag,
                        'units' => $testDef->units ?? '',
                        'reference_range' => $rangeString,
                        'notes' => $validated['notes'] ?? null,
                        'entered_by_user_id' => Auth::id(),
                    ]
                );
            }
            $orderItem->update(['status' => 'Result Ready']);
        });

        return back()->with('success', 'Results saved.');
    }

    /**
     * Verify a Lab Result (and all sibling results for the same test panel).
     * Accepts either a LabResult model (Route Model Binding) or an ID.
     */
    public function verifyResult(Request $request, $labResult)
    {
        $this->authorize('verify', LabOrder::class);

        // Defensive Coding: Handle both Model Binding and direct ID injection
        if (!($labResult instanceof LabResult)) {
            $labResult = LabResult::findOrFail($labResult);
        }

        $item = $labResult->orderItem;
        DB::transaction(function () use ($item) {
            LabResult::where('order_item_id', $item->id)->update([
                'verified_by_user_id' => Auth::id(),
                'verified_at' => now()
            ]);
            $item->update(['status' => 'Completed']);
        });

        return back()->with('success', 'Result verified.');
    }

    public function rejectResult(Request $request, $id)
    {
        $this->authorize('reject', LabOrder::class); // Ensure 'reject' permission exists in Policy

        $validated = $request->validate(['reason' => 'required|string']);
        $res = LabResult::find($id);

        if ($res) {
            $item = $res->orderItem;
            DB::transaction(function () use ($res, $item, $validated) {
                $res->update([
                    'notes' => $res->notes . " [REJECTED: " . $validated['reason'] . "]",
                    'flag' => 'Rejected'
                ]);
                $item->update(['status' => 'Sample Collected']);
            });
        }
        return back()->with('warning', 'Result rejected.');
    }

    public function rejectResultByDoctor(Request $request, $id)
    {
        $this->authorize('update', LabOrder::class);

        $validated = $request->validate(['reason' => 'required|string']);
        $res = LabResult::find($id);

        if ($res) {
            $item = $res->orderItem;
            $doctorName = Auth::user()->name;

            DB::transaction(function () use ($res, $item, $validated, $doctorName) {
                $res->update([
                    'notes' => $res->notes . " [REJECTED BY DR. $doctorName: " . $validated['reason'] . " - Repeat Requested]",
                    'flag' => 'Rejected'
                ]);
                $item->update(['status' => 'Sample Collected']);
                LabResult::where('order_item_id', $item->id)->update([
                    'verified_at' => null,
                    'verified_by_user_id' => null
                ]);
            });
        }
        return back()->with('warning', 'Result returned to Lab for repeat.');
    }

    public function markAsPrinted(Request $request)
    {
        $this->authorize('viewAny', LabOrder::class);

        $request->validate(['patient_id' => 'required']);
        LabResult::whereHas('orderItem.order', fn($q) => $q->where('patient_id', $request->patient_id))
            ->whereNotNull('verified_at')->whereNull('printed_at')->update(['printed_at' => now()]);
        return response()->json(['message' => 'Printed']);
    }

    public function review(Request $request, $patientId)
    {
        $this->authorize('viewAny', LabOrder::class);

        // Filters
        $selectedIds = $request->input('selected_ids') ? explode(',', $request->input('selected_ids')) : [];
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $query = LabResult::whereHas('orderItem.order', fn($q) => $q->where('patient_id', $patientId))
            ->with(['orderItem.service.labTest', 'test', 'labOrder', 'orderItem.order.appointment.clinician', 'verifier'])
            ->orderBy('created_at', 'desc');

        // Apply Filters
        if (!empty($selectedIds)) {
            $query->whereIn('order_item_id', $selectedIds);
        } elseif ($startDate && $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        } else {
            // Default: Show unprinted or recently verified
            $query->where(function($q) {
                $q->whereNull('printed_at')->orWhere('verified_at', '>=', Carbon::now()->subDays(30));
            })->whereNotNull('verified_at');
        }

        return Inertia::render('Lab/Review', [
            'patient' => Patient::findOrFail($patientId),
            'reportData' => $query->get()->groupBy('orderItem.order_id'),
            'printMode' => !empty($selectedIds) || ($startDate && $endDate) ? 'history' : 'new',
            'printedBy' => Auth::user()->name // Add footer info
        ]);
    }

    public function getPatientHistory(Request $request, $patientId)
    {
        $this->authorize('viewAny', LabOrder::class);

        if ($request->has('filter_type')) {
            $query = OrderItem::whereHas('order', fn($q) => $q->where('patient_id', $patientId))
                ->whereIn('status', ['Completed', 'Result Ready'])
                ->whereHas('service', fn($q) => $q->where('department', 'Laboratory'));

            if ($request->filter_type === 'single' && $request->date) {
                $query->whereDate('updated_at', Carbon::parse($request->date));
            } elseif ($request->filter_type === 'days' && $request->days) {
                $query->where('updated_at', '>=', Carbon::now()->subDays($request->days));
            }

            $items = $query->with(['service', 'labResults.test'])
                ->orderBy('updated_at', 'desc')
                ->get();

            return response()->json($items->map(function($item) {
                return [
                    'order_item_id' => $item->id,
                    'panel_name' => $item->service->name,
                    'verified_at' => $item->updated_at->format('d M Y h:i A'),
                    'results' => $item->labResults->map(function($res) {
                        return [
                            'id' => $res->id,
                            'test_name' => $res->test->name ?? 'Result',
                            'result_value' => $res->result_value,
                            'units' => $res->units,
                            'flag' => $res->flag,
                            'reference_range' => $res->reference_range,
                        ];
                    })
                ];
            }));
        }
        return response()->json([]);
    }

    public function cumulativeReport(Patient $patient, Service $test)
    {
        $this->authorize('viewAny', LabOrder::class);

        // Basic Implementation for Cumulative Report
        $results = LabResult::where('lab_test_id', $test->lab_test_id) // Assuming Service links to LabTest
            ->whereHas('orderItem.order', fn($q) => $q->where('patient_id', $patient->id))
            ->whereNotNull('verified_at')
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('Lab/CumulativeReport', [
            'patient' => $patient,
            'test' => $test,
            'results' => $results
        ]);
    }

    public function getReportData(OrderItem $orderItem)
    {
        $this->authorize('viewAny', LabOrder::class);

        $orderItem->load(['service', 'order.patient', 'order.doctor']);

        $results = LabResult::where('order_item_id', $orderItem->id)
                    ->with('test')
                    ->get();

        if ($results->isEmpty()) {
            return response()->json(['error' => 'Report not generated yet.'], 404);
        }

        $firstResult = $results->first();
        $technician = User::find($firstResult->entered_by_user_id);
        $verifier = User::find($firstResult->verified_by_user_id);

        $reportHeader = [
            'id' => $firstResult->lab_order_id,
            'created_at' => $firstResult->created_at,
            'technician' => $technician,
            'verifier' => $verifier,
            'comments' => $results->pluck('notes')->filter()->implode("\n"),
            'items' => $results->map(function($res) {
                return [
                    'id' => $res->id,
                    'parameter_name' => $res->test->name ?? $res->test_name ?? 'Parameter',
                    'result_value' => $res->result_value,
                    'unit' => $res->units,
                    'reference_range' => $res->reference_range,
                    'is_abnormal' => !in_array($res->flag, ['Normal', '']),
                ];
            })
        ];

        $response = $orderItem->toArray();
        $response['lab_result'] = $reportHeader;

        return response()->json($response);
    }
}
