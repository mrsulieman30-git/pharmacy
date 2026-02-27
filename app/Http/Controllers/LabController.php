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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class LabController extends Controller
{
    /**
     * Display the Main Lab Dashboard (Worklist, Results, Verification).
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', LabOrder::class);

        // 1. DASHBOARD STATS
        // Note: We deliberately exclude 'Pending Payment' from these counts
        // The BillObserver handles flipping ER orders from 'Pending Payment' to 'Pending'
        $stats = [
            'pending'   => OrderItem::where('status', 'Pending')
                            ->whereHas('service', fn($q) => $q->where('department', 'Laboratory'))
                            ->count(),
            'collected' => OrderItem::where('status', 'Sample Collected')->count(),
            'verify'    => OrderItem::where('status', 'Result Ready')->count(),
            'completed' => OrderItem::where('status', 'Completed')
                            ->whereDate('updated_at', \Carbon\Carbon::today())
                            ->count(),
        ];

        // 2. TAB 1: PENDING COLLECTION (The Worklist)
        // Logic: Only show items that are 'Pending' (Paid/Admitted).
        // Items with 'Pending Payment' are hidden by the status check.
        $pendingOrderIds = OrderItem::where('status', 'Pending')
            ->whereHas('service', fn($q) => $q->where('department', 'Laboratory'))
            ->select('order_id')->distinct()->pluck('order_id');

        $worklist = Order::whereIn('id', $pendingOrderIds)
            ->with(['patient', 'items' => function($q) {
                $q->where('status', 'Pending')
                  ->whereHas('service', fn($sq) => $sq->where('department', 'Laboratory'))
                  ->with('service.labTest');
            }])
            ->oldest() // First In, First Out (FIFO Queue)
            ->get()
            ->map(function ($order) {
                // Group items by Tube Type for Phlebotomy logic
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
                    'origin' => $order->origin ?? 'OPD', // e.g. 'Emergency'
                    'created_at' => $order->created_at,
                    'tubes_required' => array_values($tubes),
                ];
            });

        // 3. TAB 2: RESULT ENTRY
        // Shows items that have been collected or have results drafted
        $entryOrderIds = OrderItem::whereIn('status', ['Sample Collected', 'In-Progress'])
            ->whereHas('service', fn($q) => $q->where('department', 'Laboratory'))
            ->select('order_id')->distinct()->pluck('order_id');

        $collectedLabOrders = Order::whereIn('id', $entryOrderIds)
            ->whereHas('patient')
            ->with([
                'patient',
                'doctor', // Ensure clinician is loaded
                'items' => function($q) {
                    $q->whereIn('status', ['Sample Collected', 'In-Progress'])
                      ->whereHas('service', fn($sq) => $sq->where('department', 'Laboratory'))
                      ->with([
                          'service.labTest.tests.referenceRanges', // Panels
                          'service.labTest.referenceRanges',       // Single Tests
                          'labResult'                              // Existing results
                      ]);
                }
            ])
            ->latest('updated_at') // Most recently collected first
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

        // 4. TAB 3: VERIFICATION (Pathologist View)
        $verifyOrderIds = OrderItem::where('status', 'Result Ready')
            ->select('order_id')->distinct()->pluck('order_id');

        $resultsReadyOrders = Order::whereIn('id', $verifyOrderIds)
            ->whereHas('patient')
            ->with([
                'patient',
                'items' => function($q) {
                    $q->where('status', 'Result Ready')
                      ->with(['service', 'labResults.test']); // Eager load results for preview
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

        // 5. TAB 4: HISTORY (Archives)
        $historyPatients = Patient::whereHas('orders.items', function($q) {
                $q->whereIn('status', ['Completed', 'Verified', 'Printed']);
            })
            ->with(['orders' => function($q) {
                $q->latest()->limit(5)->with('items.service'); // Show last 5 orders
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

    /**
     * Show the Order Request Form (CPOE).
     */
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

    /**
     * Store Lab Request (CPOE).
     * Automatically sets status based on IPD (Pending) vs OPD (Pending Payment).
     */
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

        DB::transaction(function () use ($validated) {
            $user = Auth::user();

            // Check if patient is admitted (IPD)
            $admission = Admission::where('patient_id', $validated['patient_id'])
                ->where('status', 'Admitted')
                ->latest()
                ->first();

            // Determine Status: IPD -> Pending (Worklist), OPD -> Pending Payment (Hidden)
            $initialStatus = $admission ? 'Pending' : 'Pending Payment';

            // 1. Create Order Header
            $order = Order::create([
                'patient_id' => $validated['patient_id'],
                'doctor_id' => $user->id,
                'status' => 'Pending',
                'priority' => $validated['urgency'],
                'notes' => $validated['clinical_notes'] ?? 'Lab Request'
            ]);

            // 2. Find/Create Bill
            $bill = Bill::firstOrCreate(
                ['patient_id' => $validated['patient_id'], 'status' => 'Unpaid'],
                ['created_by_user_id' => $user->id]
            );

            // 3. Create Items
            foreach ($validated['service_ids'] as $serviceId) {
                $service = Service::find($serviceId);

                OrderItem::create([
                    'order_id' => $order->id,
                    'service_id' => $service->id,
                    'status' => $initialStatus,
                    'price' => $service->price,
                    'quantity' => 1
                ]);

                // Assuming Bill model has this helper, or use relationship
                // $bill->addService($service, 1);
                // Manual fallback if helper doesn't exist:
                 $bill->items()->create([
                     'service_id' => $service->id,
                     'amount' => $service->price,
                     'quantity' => 1
                 ]);
                 $bill->increment('total_amount', $service->price);
            }
        });

        // Redirect Logic
        $admission = Admission::where('patient_id', $validated['patient_id'])
            ->where('status', 'Admitted')->latest()->first();

        if ($admission) {
            return redirect()->route('ipd.patient.dashboard', $admission->id)
                ->with('success', 'Lab request submitted (Added to Bill).');
        }

        return redirect()->route('lab.index')->with('success', 'Lab request created (Waiting for Payment).');
    }

    /**
     * Bulk Update Status.
     */
    public function bulkUpdateStatus(Request $request)
    {
        $this->authorize('update', LabOrder::class);

        $request->validate(['ids' => 'required|array', 'status' => 'required|string']);
        OrderItem::whereIn('id', $request->ids)->update(['status' => $request->status]);
        return back()->with('success', 'Status updated successfully.');
    }

    /**
     * Update status for a single order item.
     */
    public function updateStatus(Request $request, OrderItem $orderItem)
    {
        $this->authorize('update', LabOrder::class);

        $validated = $request->validate([
            'status' => 'required|string|in:Pending,Pending Payment,Sample Collected,In-Progress,Result Ready,Completed,Verified,Printed,Cancelled',
        ]);

        $orderItem->update(['status' => $validated['status']]);

        return back()->with('success', 'Order item status updated successfully.');
    }

    /**
     * Store Results.
     */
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
                        'result_value' => $val,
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
     * Verify Result.
     */
    public function verifyResult(Request $request, LabResult $labResult)
    {
        $this->authorize('verify', LabOrder::class);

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

    /**
     * Reject Result.
     */
    public function rejectResult(Request $request, LabResult $labResult)
    {
        $this->authorize('reject', LabOrder::class);

        $validated = $request->validate(['reason' => 'required|string']);
        $item = $labResult->orderItem;

        DB::transaction(function () use ($labResult, $item, $validated) {
            $labResult->update([
                'notes' => $labResult->notes . " [REJECTED: " . $validated['reason'] . "]",
                'flag' => 'Rejected'
            ]);
            $item->update(['status' => 'Sample Collected']);
        });

        return back()->with('warning', 'Result rejected.');
    }

    /**
     * Reject Result By Doctor.
     */
    public function rejectResultByDoctor(Request $request, LabResult $labResult)
    {
        $this->authorize('update', LabOrder::class);

        $validated = $request->validate(['reason' => 'required|string']);
        $item = $labResult->orderItem;
        $doctorName = Auth::user()->name;

        DB::transaction(function () use ($labResult, $item, $validated, $doctorName) {
            $labResult->update([
                'notes' => $labResult->notes . " [REJECTED BY DR. $doctorName: " . $validated['reason'] . " - Repeat Requested]",
                'flag' => 'Rejected'
            ]);
            $item->update(['status' => 'Sample Collected']);
            LabResult::where('order_item_id', $item->id)->update([
                'verified_at' => null,
                'verified_by_user_id' => null
            ]);
        });

        return back()->with('warning', 'Result returned to Lab for repeat.');
    }

    /**
     * Print Report.
     */
    public function markAsPrinted(Request $request)
    {
        $this->authorize('viewAny', LabOrder::class);

        $request->validate(['patient_id' => 'required']);
        LabResult::whereHas('orderItem.order', fn($q) => $q->where('patient_id', $request->patient_id))
            ->whereNotNull('verified_at')->whereNull('printed_at')->update(['printed_at' => now()]);
        return response()->json(['message' => 'Printed']);
    }

    /**
     * Review.
     */
    public function review(Request $request, $patientId)
    {
        $this->authorize('viewAny', LabOrder::class);

        $selectedIds = $request->input('selected_ids', []);
        $query = LabResult::whereHas('orderItem.order', fn($q) => $q->where('patient_id', $patientId))
            ->with(['orderItem.service.labTest', 'test', 'labOrder', 'orderItem.order.appointment.clinician', 'verifier'])
            ->orderBy('created_at', 'desc');

        if (!empty($selectedIds)) $query->whereIn('order_item_id', $selectedIds);
        else $query->whereNull('printed_at')->whereNotNull('verified_at');

        return Inertia::render('Lab/Review', [
            'patient' => Patient::findOrFail($patientId),
            'reportData' => $query->get()->groupBy('orderItem.order_id'),
            'printMode' => empty($selectedIds) ? 'new' : 'history'
        ]);
    }

    public function getPatientHistory(Request $request, $patientId)
    {
        $this->authorize('viewAny', LabOrder::class);

        // Simple API for history charts (retained from previous)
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
        return back();
    }

    // --- API FOR PATIENT DASHBOARD POPUP ---
    /**
     * This function adapts your existing database structure (Multiple LabResult Rows)
     * into the Single Report Object format required by the PatientDashboard.vue
     */
    public function getReportData(OrderItem $orderItem)
    {
        $this->authorize('viewAny', LabOrder::class);

        // 1. Fetch Order details
        $orderItem->load(['service', 'order.patient', 'order.doctor']);

        // 2. Fetch the Results (Your DB stores them as multiple rows per order item)
        $results = LabResult::where('order_item_id', $orderItem->id)
                    ->with('test') // Assuming LabResult belongsTo LabTest
                    ->get();

        if ($results->isEmpty()) {
            return response()->json(['error' => 'Report not generated yet.'], 404);
        }

        // 3. Extract Header Info (Technician/Verifier) from the first result row
        $firstResult = $results->first();
        $technician = User::find($firstResult->entered_by_user_id);
        $verifier = User::find($firstResult->verified_by_user_id);

        // 4. Construct the "Report Object" structure for Vue
        $reportHeader = [
            'id' => $firstResult->lab_order_id,
            'created_at' => $firstResult->created_at,
            'technician' => $technician,
            'verifier' => $verifier,
            'comments' => $results->pluck('notes')->filter()->implode("\n"), // Combine notes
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

        // 5. Attach this constructed object to the order item
        $response = $orderItem->toArray();
        $response['lab_result'] = $reportHeader;

        return response()->json($response);
    }
}
