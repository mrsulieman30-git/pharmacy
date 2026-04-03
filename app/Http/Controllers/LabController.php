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
use App\Services\NotificationService;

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

        $user = Auth::user();
        $isLabRole = $user->role === 'lab';
        $hospitalLabMode = \App\Models\Setting::where('key', 'hospital_lab_mode')->value('value') === 'true';
        $filteredDeptId = null;

        if ($isLabRole && $hospitalLabMode && !empty($user->speciality)) {
            $filteredDeptId = \App\Models\LabDepartment::where('name', $user->speciality)->value('id');
        }

        $serviceFilter = function($q) use ($filteredDeptId) {
            $q->where('department', 'Laboratory');
            if ($filteredDeptId) {
                $q->whereHas('labTest', function($sq) use ($filteredDeptId) {
                    $sq->where('lab_department_id', $filteredDeptId);
                });
            }
        };

        // 1. DASHBOARD STATS
        $stats = [
            'pending'   => OrderItem::where('status', 'Pending')
                            ->whereHas('service', $serviceFilter)
                            ->whereHas('order', function($q) {
                                // IPD: Patient has active admission
                                $q->whereHas('patient.admissions', function($a) {
                                    $a->where('status', 'Admitted');
                                })
                                // OPD/Others: Check for any paid bill (not restricted to appointment match)
                                ->orWhereHas('patient.bills', function($b) {
                                     $b->where('status', 'Paid')
                                       ->where(function($sq) {
                                           $sq->whereNull('department')
                                              ->orWhere('department', '!=', 'Pharmacy');
                                       });
                                });
                            })
                            ->count(),
            'collected' => OrderItem::where('status', 'Sample Collected')->whereHas('service', $serviceFilter)->count(),
            'verify'    => OrderItem::where('status', 'Result Ready')->whereHas('service', $serviceFilter)->count(),
            'completed' => OrderItem::where('status', 'Completed')
                            ->whereDate('updated_at', Carbon::today())
                            ->count(),
        ];

        // 2. WORKLIST (Pending Collection)
        // Wait for payment unless IPD. So we check if the bill is paid, OR if patient is IPD (Admitted).
        $pendingOrderIds = OrderItem::where('status', 'Pending')
            ->whereHas('service', $serviceFilter)
            ->whereHas('order', function($q) {
                $q->whereHas('patient.admissions', function($a) {
                    $a->where('status', 'Admitted');
                })->orWhereHas('patient.bills', function($b) {
                    $b->where('status', 'Paid')
                      ->where(function($sq) {
                          $sq->whereNull('department')
                             ->orWhere('department', '!=', 'Pharmacy');
                      });
                });
            })
            ->select('order_id')->distinct()->pluck('order_id');

        $worklist = Order::whereIn('id', $pendingOrderIds)
            ->with(['patient', 'items' => function($q) use ($serviceFilter) {
                $q->where('status', 'Pending')
                  ->whereHas('service', $serviceFilter)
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
            ->whereHas('service', $serviceFilter)
            ->select('order_id')->distinct()->pluck('order_id');

        $collectedLabOrders = Order::whereIn('id', $entryOrderIds)
            ->whereHas('patient')
            ->with([
                'patient',
                'doctor',
                'items' => function($q) use ($serviceFilter) {
                    $q->whereIn('status', ['Sample Collected', 'In-Progress'])
                      ->whereHas('service', $serviceFilter)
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
            ->map(function ($order) use ($serviceFilter) {
                $pendingCount = OrderItem::where('order_id', $order->id)
                    ->whereIn('status', ['Pending', 'Sample Collected', 'In-Progress'])
                    ->whereHas('service', $serviceFilter)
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

        $cbcSettings = [
            'analyzer_type' => \App\Models\Setting::where('key', 'lab_cbc_analyzer_type')->value('value') ?: '5-part',
            'enabled_params' => json_decode(\App\Models\Setting::where('key', 'lab_cbc_enabled_params')->value('value') ?: '[]', true),
        ];

        return Inertia::render('Lab/Dashboard', [
            'stats' => $stats,
            'worklist' => $worklist,
            'collectedLabOrders' => $collectedLabOrders,
            'resultsReadyOrders' => $resultsReadyOrders,
            'historyPatients' => $historyPatients,
            'cbcSettings' => $cbcSettings,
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

        // ── NOTIFICATION: Inform lab team about the new request ──
        try {
            $patient      = Patient::find($validated['patient_id']);
            $patientName  = $patient ? $patient->first_name . ' ' . $patient->last_name : 'Unknown';
            $testCount    = count($validated['service_ids']);
            $urgencyLabel = $validated['urgency'];

            NotificationService::notifyRole(
                ['lab', 'Lab', 'laboratory', 'Laboratory', 'Lab Technician'],
                '🔬 New Lab Request',
                "{$urgencyLabel} priority — {$testCount} test(s) ordered for {$patientName}.",
                route('lab.index'),
                $urgencyLabel === 'Stat' ? 'error' : ($urgencyLabel === 'Urgent' ? 'warning' : 'info')
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Lab request notification failed: ' . $e->getMessage());
        }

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

    public function bulkStoreResults(Request $request)
    {
        Log::info("Lab bulkStoreResults triggered", ['count' => count($request->results ?? [])]);
        $this->authorize('update', LabOrder::class);

        $validated = $request->validate([
            'results' => 'required|array',
            'results.*.order_item_id' => 'required|exists:order_items,id',
            'results.*.value' => 'required',
            'results.*.flag' => 'nullable|string',
            'results.*.notes' => 'nullable|string',
            'results.*.lab_test_id' => 'nullable|exists:lab_tests,id'
        ]);

        // Collect unique orders so we notify each doctor/patient once
        $notifiedOrderIds = [];

        try {
            DB::transaction(function () use ($validated, &$notifiedOrderIds) {
                foreach ($validated['results'] as $resData) {
                    $orderItem = OrderItem::find($resData['order_item_id']);
                    $testId = $resData['lab_test_id'];

                    Log::info("Processing result for item {$orderItem->id}");

                    $labOrder = LabOrder::firstOrCreate(
                        ['order_id' => $orderItem->order_id],
                        [
                            'patient_id' => $orderItem->order->patient_id,
                            'lab_ref' => LabOrder::generateLabRef()
                        ]
                    );

                    $testDef = $testId ? LabTest::find($testId) : ($orderItem->service->labTest ?? null);

                    if (!$testId && $testDef) {
                        $testId = $testDef->id;
                    }

                    $numVal = is_numeric($resData['value']) ? (float)$resData['value'] : null;

                    LabResult::updateOrCreate(
                        ['order_item_id' => $orderItem->id, 'lab_test_id' => $testId],
                        [
                            'lab_order_id'      => $labOrder->id,
                            'result_value'      => (string) $resData['value'],
                            'result_numeric'    => $numVal,
                            'flag'              => $resData['flag'] ?? 'Normal',
                            'units'             => $testDef->units ?? '',
                            'reference_range'   => $resData['reference_range'] ?? '',
                            'notes'             => $resData['notes'] ?? null,
                            'entered_by_user_id'=> Auth::id(),
                        ]
                    );

                    $orderItem->update(['status' => 'Result Ready']);

                    // Track which orders need notifications (avoid duplicate per order)
                    $notifiedOrderIds[$orderItem->order_id] = $orderItem->order_id;
                }
            });
            Log::info("Bulk results saved successfully");
        } catch (\Exception $e) {
            Log::error("Bulk store failed", ['error' => $e->getMessage()]);
            throw $e;
        }

        // ── NOTIFICATIONS: Notify doctor and patient for each affected order ──
        foreach ($notifiedOrderIds as $orderId) {
            try {
                $order = Order::with(['patient', 'doctor'])->find($orderId);
                if (!$order) continue;

                $patientName = optional($order->patient)->first_name . ' ' . optional($order->patient)->last_name;

                // Notify ordering doctor
                if ($order->doctor_id) {
                    $doctor = User::find($order->doctor_id);
                    if ($doctor) {
                        NotificationService::notifyUser(
                            $doctor,
                            '🔬 Lab Results Entered',
                            "Results have been entered for {$patientName} and are awaiting your review.",
                            route('lab.review', $order->patient_id),
                            'info'
                        );
                    }
                }

                // Notify patient portal user
                if ($order->patient) {
                    NotificationService::notifyPatientUser(
                        $order->patient,
                        '✅ Lab Results Ready',
                        'Your lab results have been processed. Please log in to your portal to view them.',
                        route('portal.lab-results'),
                        'success'
                    );
                }
            } catch (\Throwable $e) {
                Log::warning('Post-result notification failed for order ' . $orderId . ': ' . $e->getMessage());
            }
        }

        return back()->with('success', 'Bulk results saved successfully.');
    }

    public function storeResult(Request $request, OrderItem $orderItem)
    {
        $this->authorize('update', LabOrder::class);

        $validated = $request->validate([
            'results' => 'required|array|min:1',
            'notes' => 'nullable|string'
        ]);

        if (empty($validated['results'])) {
            return back()->withErrors(['results' => 'No results provided.']);
        }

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
                        'lab_order_id'      => $labOrder->id,
                        'result_value'      => (string) $val,
                        'result_numeric'    => $numVal,
                        'flag'              => $flag,
                        'units'             => $testDef->units ?? '',
                        'reference_range'   => $rangeString,
                        'notes'             => $validated['notes'] ?? null,
                        'entered_by_user_id'=> Auth::id(),
                    ]
                );
            }
            $orderItem->update(['status' => 'Result Ready']);
        });

        // ── NOTIFICATIONS: Inform doctor and patient about the entered results ──
        try {
            $order       = $orderItem->order()->with(['patient', 'doctor'])->first();
            $patientName = optional($order->patient)->first_name . ' ' . optional($order->patient)->last_name;
            $testName    = $orderItem->service->name ?? 'Lab Test';

            // Notify ordering doctor
            if ($order && $order->doctor_id) {
                $doctor = User::find($order->doctor_id);
                if ($doctor) {
                    NotificationService::notifyUser(
                        $doctor,
                        '🔬 Lab Results Entered',
                        "{$testName} results entered for {$patientName}. Awaiting your review.",
                        route('lab.review', $order->patient_id),
                        'info'
                    );
                }
            }

            // Notify patient portal user
            if ($order && $order->patient) {
                NotificationService::notifyPatientUser(
                    $order->patient,
                    '✅ Lab Results Ready',
                    "Your {$testName} results are ready. Log in to your portal to view them.",
                    route('portal.lab-results'),
                    'success'
                );
            }
        } catch (\Throwable $e) {
            Log::warning('storeResult notification failed: ' . $e->getMessage());
        }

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

        // ── NOTIFICATIONS: Inform doctor + patient upon verification ──
        $order = $item->order()->with('patient')->first();
        if ($order && $order->doctor_id) {
            $doctor = User::find($order->doctor_id);
            if ($doctor) {
                $patientName = optional($order->patient)->first_name . ' ' . optional($order->patient)->last_name;
                $testName    = $item->service->name ?? 'Lab Test';
                NotificationService::notifyUser(
                    $doctor,
                    '✅ Lab Result Verified',
                    "{$testName} results for {$patientName} have been verified and are ready for review.",
                    route('lab.review', $order->patient_id),
                    'success'
                );
            }
        }

        // Also notify the patient portal user
        if ($order && $order->patient) {
            $testName = $item->service->name ?? 'Lab Test';
            NotificationService::notifyPatientUser(
                $order->patient,
                '✅ Lab Results Verified',
                "Your {$testName} results have been officially verified by the laboratory. You can now view them in your portal.",
                route('portal.lab-results'),
                'success'
            );
        }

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

        // Notify lab team about the doctor's rejection
        NotificationService::notifyRole(
            ['Lab Technician', 'Laboratory'],
            'Result Repeat Requested',
            "Dr. {$doctorName} has requested a repeat for Order Item #{$item->id}. Reason: {$validated['reason']}",
            route('lab.index'),
            'warning'
        );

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

    /**
     * Display Lab Reports with data filters.
     */
    public function reportsIndex(Request $request): Response
    {
        $period = $request->get('period', 'today');
        $startDate = now()->startOfDay();
        $endDate = now()->endOfDay();

        switch ($period) {
            case 'yesterday':
                $startDate = now()->subDay()->startOfDay();
                $endDate = now()->subDay()->endOfDay();
                break;
            case 'week':
                $startDate = now()->subDays(7)->startOfDay();
                break;
            case 'month':
                $startDate = now()->startOfMonth();
                break;
            case 'custom':
                if ($request->has('start_date') && $request->has('end_date')) {
                    $startDate = Carbon::parse($request->get('start_date'))->startOfDay();
                    $endDate = Carbon::parse($request->get('end_date'))->endOfDay();
                }
                break;
        }

        $testId = $request->get('test_id');

        $tests = LabTest::select('id', 'name')->get();

        // --- AGGREGATES FOR CHART & STATS (Entire Range) ---
        $allResults = LabResult::with(['labOrder.patient'])
            ->when($testId, fn($q) => $q->where('lab_test_id', $testId))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $summary = [
            'total' => $allResults->count(),
            'male' => 0,
            'female' => 0,
            'children' => 0,
            'adult' => 0,
            'elderly' => 0,
            'cities' => []
        ];

        foreach ($allResults as $res) {
            $patient = $res->labOrder->patient ?? null;
            if ($patient) {
                $gender = strtolower($patient->gender ?? '');
                if ($gender === 'male') $summary['male']++;
                elseif ($gender === 'female') $summary['female']++;

                $age = $patient->date_of_birth ? Carbon::parse($patient->date_of_birth)->age : null;
                if ($age !== null) {
                    if ($age < 18) $summary['children']++;
                    elseif ($age <= 60) $summary['adult']++;
                    else $summary['elderly']++;
                }

                $city = 'Unknown';
                if (is_array($patient->addresses)) {
                    foreach ($patient->addresses as $addr) {
                        if (!empty($addr['city'])) {
                            $city = $addr['city'];
                            break;
                        }
                    }
                }
                $summary['cities'][$city] = ($summary['cities'][$city] ?? 0) + 1;
            }
        }

        // Timeline Aggregation (Numerical results graph)
        $timeline = $allResults->groupBy(function($res) {
            return $res->created_at->format('Y-m-d');
        })->map(function($group) {
            return [
                'date' => $group->first()->created_at->format('Y-m-d'),
                'avg_value' => $group->avg('result_numeric') ?? 0,
            ];
        })->values()->toArray();

        // 3. Main Data Aggregation Query (Paginated)
        $results = LabResult::with(['labOrder.patient', 'test'])
            ->when($testId, fn($q) => $q->where('lab_test_id', $testId))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Lab/Reports', [
            'tests' => $tests,
            'results' => $results,
            'summary' => $summary,
            'timeline' => $timeline,
            'filters' => [
                'period' => $period,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'test_id' => $testId
            ]
        ]);
    }

    /**
     * Export Lab Reports to CSV.
     */
    public function exportReports(Request $request)
    {
        $period = $request->get('period', 'today');
        $startDate = now()->startOfDay();
        $endDate = now()->endOfDay();

        switch ($period) {
            case 'yesterday':
                $startDate = now()->subDay()->startOfDay();
                $endDate = now()->subDay()->endOfDay();
                break;
            case 'week':
                $startDate = now()->subDays(7)->startOfDay();
                break;
            case 'month':
                $startDate = now()->startOfMonth();
                break;
            case 'custom':
                if ($request->has('start_date') && $request->has('end_date')) {
                    $startDate = Carbon::parse($request->get('start_date'))->startOfDay();
                    $endDate = Carbon::parse($request->get('end_date'))->endOfDay();
                }
                break;
        }

        $testId = $request->get('test_id');

        $results = LabResult::with(['labOrder.patient', 'test'])
            ->when($testId, fn($q) => $q->where('lab_test_id', $testId))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $filename = "lab_report_" . date('Ymd_His') . ".csv";
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function() use ($results) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Test Name', 'Result', 'Type', 'Gender', 'Age', 'City', 'Phone', 'Date']);

            foreach ($results as $res) {
                $patient = $res->labOrder->patient ?? null;
                $age = $patient && $patient->date_of_birth ? Carbon::parse($patient->date_of_birth)->age : 'N/A';
                
                // Address City parsing
                $city = 'N/A';
                if ($patient && is_array($patient->addresses)) {
                    foreach ($patient->addresses as $addr) {
                        if (!empty($addr['city'])) {
                            $city = $addr['city'];
                            break;
                        }
                    }
                }

                fputcsv($file, [
                    $res->id,
                    $res->test->name ?? 'N/A',
                    $res->result_value,
                    $res->flag,
                    $patient->gender ?? 'N/A',
                    $age,
                    $city,
                    $patient->primary_phone ?? 'N/A',
                    $res->created_at->format('Y-m-d H:i')
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
    public function offlineSync(Request $request)
    {
        $this->authorize('update', LabOrder::class);

        $validated = $request->validate([
            'item_id' => 'required|exists:order_items,id',
            'status' => 'required|string',
            'collected_at' => 'nullable|string'
        ]);

        DB::transaction(function () use ($validated) {
            $item = OrderItem::find($validated['item_id']);
            
            // Deduct inventory similar to bulkUpdateStatus if applicable
            if ($validated['status'] === 'Sample Collected' && $item->status !== 'Sample Collected') {
                $labTest = $item->service->labTest ?? null;
                if ($labTest) {
                    $linkedItems = $labTest->inventoryItems;
                    foreach ($linkedItems as $inventoryItem) {
                        $qtyUsed = (float)$inventoryItem->pivot->quantity_used;
                        if ($inventoryItem->sub_units > 1 && $inventoryItem->pivot->unit_used !== $inventoryItem->unit) {
                            $qtyUsed = $qtyUsed / $inventoryItem->sub_units;
                        }
                        $inventoryItem->decrement('quantity_in_stock', $qtyUsed);
                    }
                }
            }
            
            $item->update([
                'status' => $validated['status'],
                'updated_at' => $validated['collected_at'] ?? now()
            ]);
        });

        return response()->json(['success' => true]);
    }
}
