<?php
// File purpose: Manages Emergency Department workflows and triage | Agent role: backend_security_reviewer | Date: 2026-02-20 | Changelog: // changes: added throttle middleware to prevent DoS attacks on ER registration

namespace App\Http\Controllers;

use App\Models\EmergencyVisit;
use App\Models\Patient;
use App\Models\Bill;
use App\Models\Service;
use App\Models\User;
use App\Models\Admission;
use App\Models\Bed;
use App\Models\Vital;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use App\Services\News2Calculator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class EmergencyController extends Controller
{
    /**
     * Constructor to apply security middleware.
     */
    // Constructor removed to avoid parent constructor issues.
    // Middleware can be applied in routes or a middleware group if needed,
    // or by calling middleware() in a method if supported, but typically constructors are best.
    // However, if parent doesn't have one, just calling $this->middleware is fine.
    // Let's rely on route-based throttling if this persists, OR just remove parent::__construct() call which we already did.
    // Wait, the previous fix removed parent::__construct(), but the error persisted?
    // Ah, if BaseController uses traits, they might have constructors? No, standard Laravel Controller doesn't.
    // Let's stick to the previous fix (removing parent::) but verify it was applied correctly.
    // Actually, I will remove the constructor entirely and apply middleware via Route definition or property if possible in Laravel 12?
    // Standard way is constructor. I will re-apply strictly without parent call.

    public function __construct()
    {
        $this->middleware('throttle:10,1')->only('store');
    }

    /**
     * Display the Emergency Department dashboard (The Whiteboard).
     */
    public function index(): Response
    {
        // Fetch active ER visits
        $query = EmergencyVisit::with(['patient', 'doctor'])
            ->whereNull('discharge_time') // Only active patients
            ->whereIn('status', ['Triage', 'Waiting', 'In-Treatment']);

        if (strtolower(Auth::user()->role) === 'doctor') {
            $query->where('assigned_doctor_id', Auth::id());
        }

        $visits = $query->orderByRaw("FIELD(triage_level, '1', '2', '3', '4', '5')") // Sort by acuity (1 is highest)
            ->orderBy('arrival_time')
            ->get()
            ->map(function ($visit) {
                $visit->triage_color = $visit->triage_color; // Append accessor if exists
                return $visit;
            });

        // Calculate Stats
        $stats = [
            'waiting' => $visits->where('status', 'Waiting')->count(),
            'critical' => $visits->whereIn('triage_level', ['1', '2'])->count(),
            // Flexible check for doctors: counts all users with role 'Doctor'
            'doctors_on_duty' => User::where('role', 'Doctor')->count()
        ];

        return Inertia::render('Emergency/Index', [
            'visits' => $visits,
            'stats' => $stats
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('Emergency/Register');
    }

    /**
     * Store a newly created resource in storage.
     * Handles Patient Creation + Visit + Initial Bill
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            // Patient Info
            'first_name' => 'required|string',
            'last_name' => 'required|string',
            'date_of_birth' => 'required|date',
            'gender' => 'required|string',
            'primary_phone' => 'required|string',

            // Clinical Info
            'chief_complaint' => 'required|string',
            'triage_level' => 'required|in:1,2,3,4,5',
            'bp_systolic' => 'nullable|string',
            'bp_diastolic' => 'nullable|string',
            'heart_rate' => 'nullable|string',
            'temperature' => 'nullable|string',
            'spo2' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated) {
            // 1. Find or Create Patient
            // Generate sequential ER ID
            $lastErPatient = Patient::where('uhid', 'like', 'ER-%')->orderBy('id', 'desc')->first();
            $nextNumber = 1;
            if ($lastErPatient) {
                $lastNumber = intval(str_replace('ER-', '', $lastErPatient->uhid));
                $nextNumber = $lastNumber + 1;
            }
            $erUhid = 'ER-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);

            $patient = Patient::firstOrCreate(
                ['primary_phone' => $validated['primary_phone']],
                [
                    'first_name' => $validated['first_name'],
                    'last_name' => $validated['last_name'],
                    'date_of_birth' => $validated['date_of_birth'],
                    'gender' => $validated['gender'],
                    'primary_phone_country_code' => '+249', // FIX: Default Country Code
                    'uhid' => $erUhid,
                    'created_by_user_id' => Auth::id()
                ]
            );

            // 2. Generate Initial Consultation Bill
            $erService = Service::firstOrCreate(
                ['name' => 'Emergency Consultation'],
                ['price' => 50.00, 'department' => 'Emergency', 'code' => 'ER001']
            );

            $bill = Bill::create([
                'patient_id' => $patient->id,
                'status' => 'Unpaid',
                'total_amount' => $erService->price,
                'created_by_user_id' => Auth::id()
            ]);

            // Add service to bill items (Preventing 1364 error here too)
            $bill->items()->create([
                'service_id' => $erService->id,
                'quantity' => 1,
                'unit_price' => $erService->price,
                'amount' => $erService->price,
                'total_price' => $erService->price, // Ensure compatibility
            ]);

            // 3. Create Visit Record
            EmergencyVisit::create([
                'patient_id' => $patient->id,
                'bill_id' => $bill->id,
                'arrival_time' => now(),
                'chief_complaint' => $validated['chief_complaint'],
                'triage_level' => $validated['triage_level'],
                'bp_systolic' => $validated['bp_systolic'],
                'bp_diastolic' => $validated['bp_diastolic'],
                'heart_rate' => $validated['heart_rate'],
                'temperature' => $validated['temperature'],
                'spo2' => $validated['spo2'],
                'status' => 'Waiting',
                'registered_by_user_id' => Auth::id(),
            ]);
        });

        return redirect()->route('emergency.index')->with('success', 'Patient Triage Complete & Registered.');
    }

    /**
     * Display the specified resource (The Cockpit).
     */
    public function show($id): Response
    {
        $visit = EmergencyVisit::with([
            'patient',
            'patient.bills', // Ensure full billing history is loaded
            'patient.vitals' => fn($q) => $q->latest()->limit(10)->with('user'),

            // FIX: Eager load 'labResult' so we can show findings in the popup
            'patient.orders' => fn($q) => $q->latest()->limit(5)->with([
                'items.service',
                'items.labResult', // <--- ADD THIS
                'doctor'
            ]),

            'bill.items.service',
            'admission'
        ])->findOrFail($id);

        $visit->patient->age = \Carbon\Carbon::parse($visit->patient->date_of_birth)->age;

        $services = Service::withSum('inventoryItems', 'quantity_in_stock')
            ->orderBy('department')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'price', 'department', 'status']);


        // Calculate Discharge Checklist (Unify with IPD)
        $unpaidBillsCount = ($visit->bill && strtolower($visit->bill->status) === 'unpaid') ? 1 : 0;
        
        $pendingOrdersCount = \App\Models\Order::where('patient_id', $visit->patient_id)
            ->where('created_at', '>=', $visit->arrival_time)
            ->where('status', 'Pending')
            ->count();

        // Calculate NEWS2 for current view
        $latestVital = $visit->patient->vitals->first();
        $news2Data = $latestVital ? News2Calculator::calculate([
            'bp_systolic' => $latestVital->bp_systolic,
            'heart_rate' => $latestVital->heart_rate,
            'temperature_celsius' => $latestVital->temperature_celsius ?? $latestVital->temperature,
            'oxygen_saturation' => $latestVital->oxygen_saturation ?? $latestVital->spo2,
            'respiratory_rate' => $latestVital->respiratory_rate,
        ]) : null;

        return Inertia::render('Emergency/Cockpit', [
            'visit' => $visit,
            'checklist' => [
                'unpaid_bills' => $unpaidBillsCount,
                'pending_orders' => $pendingOrdersCount
            ],
            'news2' => $news2Data,
            'doctors' => \App\Models\User::where('role', 'Doctor')->get(['id', 'name']),
            'services' => $services,
            'clinics' => \App\Models\Clinic::with(['users' => function($q) { 
                $q->whereIn('role', ['doctor', 'clinician'])->select('users.id', 'name'); 
            }])->get(['id', 'name']),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $visit = EmergencyVisit::findOrFail($id);
        $newStatus = $request->input('status');

        if ($newStatus === 'Discharged') {
            $unpaidBillsCount = ($visit->bill && strtolower($visit->bill->status) === 'unpaid') ? 1 : 0;
            $pendingOrdersCount = \App\Models\Order::where('patient_id', $visit->patient_id)
                ->where('created_at', '>=', $visit->arrival_time)
                ->where('status', 'Pending')
                ->count();

            if ($unpaidBillsCount > 0 || $pendingOrdersCount > 0) {
                return back()->withErrors(['discharge' => 'Discharge blocked! Unpaid ER bill or pending laboratory/radiology orders exist.']);
            }
        }

        $visit->update($request->only(['doctor_notes', 'status']));

        return back()->with('success', 'Clinical details updated.');
    }

    /**
     * Store Vitals (Unified History).
     */
    public function storeVitals(Request $request, $id)
    {
        $visit = EmergencyVisit::findOrFail($id);

        $request->validate([
            'bp_systolic' => 'nullable',
            'heart_rate' => 'nullable',
        ]);

        // 1. Update the ER Visit Record (Immediate View)
        $visit->update($request->only(['bp_systolic', 'bp_diastolic', 'heart_rate', 'temperature', 'spo2', 'weight']));

        // 2. Create History Record
        Vital::create([
            'patient_id' => $visit->patient_id,
            // FIX: Provide BOTH IDs to satisfy different database schema versions
            'entered_by_user_id' => Auth::id(),
            'recorded_by_user_id' => Auth::id(),
            'source' => 'Emergency',
            'bp_systolic' => $request->bp_systolic,
            'bp_diastolic' => $request->bp_diastolic,
            'heart_rate' => $request->heart_rate,
            'temperature' => $request->temperature,
            'spo2' => $request->spo2,
            'weight' => $request->weight,
        ]);

        // 3. NEWS2 Early Warning Score
        $news2 = News2Calculator::calculate([
            'bp_systolic' => $request->bp_systolic,
            'heart_rate' => $request->heart_rate,
            'temperature_celsius' => $request->temperature,
            'oxygen_saturation' => $request->spo2,
            // Assuming default for others if not in ER form yet
        ]);

        if ($news2['score'] >= 5) {
            session()->flash('sepsis_alert', [
                'score' => $news2['score'],
                'level' => $news2['level'],
                'action' => $news2['action'],
                'breakdown' => $news2['breakdown'],
                'patient_name' => $visit->patient->full_name
            ]);
        }

        return back()->with('success', 'Vitals recorded successfully.');
    }

    /**
     * Store Orders (Bulk / Cart System).
     */
    public function storeOrder(Request $request, $id)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.service_id' => 'required|exists:services,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.dose' => 'nullable|string',
            'items.*.frequency' => 'nullable|string',
            'items.*.duration' => 'nullable|string',
        ]);

        $visit = EmergencyVisit::findOrFail($id);

        DB::transaction(function () use ($visit, $request) {
            // 1. Ensure Bill Exists (For Non-Pharmacy Items)
            $bill = Bill::firstOrCreate(
                ['id' => $visit->bill_id],
                [
                    'patient_id' => $visit->patient_id,
                    'status' => 'Unpaid',
                    'total_amount' => 0,
                    'created_by_user_id' => Auth::id()
                ]
            );

            // 2. Create Order Container
            $order = Order::create([
                'patient_id' => $visit->patient_id,
                'doctor_id' => Auth::id(),
                'status' => 'Pending',
                'notes' => 'Emergency Cart Order'
            ]);

            $totalBatchCost = 0;

            foreach ($request->items as $itemData) {
                $service = Service::findOrFail($itemData['service_id']);
                $qty = $itemData['quantity'] ?? 1;
                $lineTotal = $service->price * $qty;
                $isPharmacy = in_array($service->department, ['Pharmacy', 'Medicines']);

                // A. Determine Status
                // Pharmacy: Prescribed (sent to pharmacy queue, not blocked by finance yet)
                // Emergency Lab/Radio: 'Pending' (bypass billing blockade for ER patients)
                if ($isPharmacy) {
                    $status = 'Prescribed';
                } else {
                    // Force Pending so it shows up in Lab/Radiology immediately
                    $status = 'Pending';
                }

                // B. Create Clinical Order Item
                OrderItem::create([
                    'order_id' => $order->id,
                    'service_id' => $service->id,
                    'status' => $status,
                    'cost' => $lineTotal,
                    'quantity' => $qty,
                    'dose' => $itemData['dose'] ?? null,
                    'frequency' => $itemData['frequency'] ?? null,
                    'duration' => $itemData['duration'] ?? null,
                ]);

                // C. Financial Bill Item
                // CRITICAL FIX: Only bill Non-Pharmacy items here.
                // Pharmacy items are billed by the Pharmacist during dispensing.
                if (!$isPharmacy) {
                    $bill->items()->create([
                        'service_id' => $service->id,
                        'quantity' => $qty,
                        'unit_price' => $service->price,
                        'amount' => $lineTotal,
                        'total_price' => $lineTotal,
                    ]);
                    $totalBatchCost += $lineTotal;
                }
            }

            // 3. Update Bill Total (Only if items were added)
            if ($totalBatchCost > 0) {
                $bill->increment('total_amount', $totalBatchCost);
                if (!$visit->bill_id) $visit->update(['bill_id' => $bill->id]);
            }
        });

        return back()->with('success', 'Orders placed successfully.');
    }

    /**
     * Admit Patient to IPD.
     */
    public function admit(Request $request, $id)
    {
        $request->validate(['ward_name' => 'required|string']);

        $visit = EmergencyVisit::findOrFail($id);

        DB::transaction(function() use ($visit, $request) {
            // 1. Create Pending Admission Request without assigning a Bed
            $admission = Admission::create([
                'patient_id' => $visit->patient_id,
                'bed_id' => null, // Left null until IPD assigns it
                'admitting_doctor_id' => Auth::id(),
                'reason_for_admission' => $visit->chief_complaint . " (ER Request to Ward: " . $request->ward_name . ")",
                'status' => 'Requested', // Important trigger for IPD
                'admission_time' => now(), // Considered requested time
            ]);

            // 2. Update ER Visit
            $visit->update([
                'status' => 'Admitted', // ER considers this patient out of their queue
                'admission_id' => $admission->id,
                'discharge_time' => now() // Discharged from ER -> Waiting IPD transfer
            ]);
        });

        return redirect()->route('emergency.index')->with('success', 'Admission request sent to IPD.');
    }

    /**
     * API: Get Available Beds for Admission Modal.
     */
    public function getAvailableBeds()
    {
        // Actually returns Unique Wards for ER doctors to pick from
        $wards = Bed::select('ward')->distinct()->pluck('ward');
        return response()->json($wards);
    }

    /**
     * Discharge patient from ER.
     */
    public function discharge(Request $request, $id)
    {
        $request->validate(['instructions' => 'nullable|string']);
        $visit = EmergencyVisit::findOrFail($id);

        $notes = $visit->doctor_notes;
        if ($request->filled('instructions')) {
            $notes .= "\n[Discharge Instructions: " . $request->instructions . " on " . now()->toDateTimeString() . "]";
        }

        // Unified Discharge Safety Checklist Guard
        $unpaidBillsCount = ($visit->bill && strtolower($visit->bill->status) === 'unpaid') ? 1 : 0;
        $pendingOrdersCount = \App\Models\Order::where('patient_id', $visit->patient_id)
            ->where('created_at', '>=', $visit->arrival_time)
            ->where('status', 'Pending')
            ->count();

        if ($unpaidBillsCount > 0 || $pendingOrdersCount > 0) {
            return back()->withErrors(['discharge' => 'Discharge blocked! Unpaid ER bill or pending laboratory/radiology orders exist.']);
        }

        $visit->update([
            'status' => 'Discharged',
            'discharge_time' => now(),
            'doctor_notes' => $notes
        ]);

        return redirect()->route('emergency.index')->with('success', 'Patient discharged from Emergency.');
    }

    /**
     * Transfer patient from ER.
     */
    public function transfer(Request $request, $id)
    {
        $validated = $request->validate([
            'transfer_type' => 'required|in:external,internal',
            'destination' => 'required_if:transfer_type,external|string|nullable',
            'internal_clinic_id' => 'required_if:transfer_type,internal|exists:clinics,id|nullable',
            'internal_clinician_id' => 'required_if:transfer_type,internal|exists:users,id|nullable',
        ]);

        $visit = EmergencyVisit::findOrFail($id);
        
        if ($validated['transfer_type'] === 'internal') {
            $appointment = \App\Models\Appointment::create([
                'patient_id' => $visit->patient_id,
                'clinician_id' => $validated['internal_clinician_id'],
                'clinic_id' => $validated['internal_clinic_id'],
                'appointment_time' => now()->addMinutes(15),
                'duration_minutes' => 30,
                'status' => 'Scheduled',
                'reason_for_visit' => 'Transferred from ER: ' . $visit->chief_complaint,
                'created_by_user_id' => \Illuminate\Support\Facades\Auth::id(),
            ]);

            $bill = \App\Models\Bill::firstOrCreate(
                ['appointment_id' => $appointment->id],
                ['patient_id' => $appointment->patient_id, 'status' => 'Unpaid', 'created_by_user_id' => \Illuminate\Support\Facades\Auth::id()]
            );

            $consultationService = \App\Models\Service::where('name', 'Consultation')->first();
            if ($consultationService) {
                if (!$bill->items()->where('service_id', $consultationService->id)->exists()) {
                    $bill->addService($consultationService, 1);
                }
            }

            $clinicName = \App\Models\Clinic::find($validated['internal_clinic_id'])->name ?? 'Internal Clinic';
            $doctorName = \App\Models\User::find($validated['internal_clinician_id'])->name ?? 'Clinician';
            $logDest = "Internal Transfer to $clinicName (Dr. $doctorName)";
            
        } else {
            $logDest = "External Transfer to " . $validated['destination'];
        }

        $visit->update([
            'status' => 'Transferred',
            'discharge_time' => now(),
            'doctor_notes' => $visit->doctor_notes . "\n[TRANSFERRED]\nTransfer Type: " . ucfirst($validated['transfer_type']) . "\nDestination: " . $logDest,
        ]);

        return redirect()->route('emergency.index')->with('success', 'Patient transferred.');
    }
}
