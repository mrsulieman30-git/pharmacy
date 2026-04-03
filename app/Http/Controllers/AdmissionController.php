<?php
// File purpose: Manages Patient Admissions, Transfers, and Auto-Billing Discharges | Agent role: ipd_domain_expert | Date: 2026-02-21 | Changelog: // changes: added transfer logic, auto-billing to discharge, and cleaning status triggers

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Bed;
use App\Models\NursingNote;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\User;
use App\Models\Vital;
use App\Models\Bill;
use App\Models\Service;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class AdmissionController extends Controller
{
    /**
     * Show the form for creating a new admission.
     */
    public function create(Request $request): Response
    {
        $request->validate([
            'bed_id' => 'required|exists:beds,id'
        ]);

        return Inertia::render('IPD/Admit', [
            'bed' => Bed::findOrFail($request->bed_id),
            'patients' => Patient::orderBy('first_name')
                ->get(['id', 'first_name', 'last_name', 'date_of_birth', 'uhid']),
            'clinicians' => User::whereIn('role', ['doctor', 'clinician'])
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    /**
     * Store a newly created admission.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'bed_id'              => 'required|exists:beds,id',
            'patient_id'          => 'required|exists:patients,id',
            'admitting_doctor_id' => 'required|exists:users,id',
            'reason_for_admission'=> 'required|string',
        ]);

        $bed = Bed::findOrFail($validated['bed_id']);

        if ($bed->status !== 'Available') {
            return back()->withErrors(['bed_id' => 'This bed is not available.'])->withInput();
        }

        $admission = null;

        DB::transaction(function () use ($validated, $bed, &$admission) {
            $admission = Admission::create([
                'patient_id'           => $validated['patient_id'],
                'bed_id'               => $validated['bed_id'],
                'admitting_doctor_id'  => $validated['admitting_doctor_id'],
                'reason_for_admission' => $validated['reason_for_admission'],
                'admission_time'       => now(),
                'status'               => 'Admitted',
            ]);

            $bed->update(['status' => 'Occupied']);
        });

        // ── NOTIFICATIONS: Inform admitting doctor + nursing team about the new admission ──
        try {
            $patient    = Patient::find($validated['patient_id']);
            $patientName = $patient ? $patient->first_name . ' ' . $patient->last_name : 'Unknown';
            $bedLabel   = $bed->bed_number ?? ('Bed #' . $bed->id);
            $link       = $admission ? route('ipd.patient.dashboard', $admission->id) : route('ipd.index');

            // Notify the admitting doctor (only if not self-admitting)
            $doctor = User::find($validated['admitting_doctor_id']);
            if ($doctor && $doctor->id !== Auth::id()) {
                NotificationService::notifyUser(
                    $doctor,
                    '🏥 Patient Admitted',
                    "{$patientName} has been admitted under your care ({$bedLabel}).",
                    $link,
                    'info'
                );
            }

            // Notify all nurses
            NotificationService::notifyRole(
                ['Nurse', 'nurse', 'Nursing'],
                '🛑 New Admission',
                "{$patientName} admitted to {$bedLabel}. Reason: {$validated['reason_for_admission']}.",
                $link,
                'warning'
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Admission notification failed: ' . $e->getMessage());
        }

        return redirect()->route('ipd.index')->with('success', 'Patient admitted successfully.');
    }

    /**
     * Transfer patient to a new bed.
     */
    public function transfer(Request $request, $admissionId)
    {
        $request->validate([
            'new_bed_id' => 'required|exists:beds,id'
        ]);

        $admission = Admission::with('bed')->findOrFail($admissionId);
        $newBed = Bed::findOrFail($request->new_bed_id);

        if ($newBed->status !== 'Available') {
            return back()->withErrors(['new_bed_id' => 'Selected bed is not available.']);
        }

        DB::transaction(function () use ($admission, $newBed) {
            // 1. Mark old bed as needing cleaning
            $admission->bed->update(['status' => 'Cleaning']);

            // 2. Transfer patient to new bed
            $admission->update(['bed_id' => $newBed->id]);

            // 3. Mark new bed as occupied
            $newBed->update(['status' => 'Occupied']);
        });

        return back()->with('success', 'Patient transferred successfully. Old bed flagged for cleaning.');
    }

    /**
     * Assign a bed to a requested admission.
     */
    public function assignBed(Request $request, $admissionId)
    {
        $request->validate([
            'bed_id' => 'required|exists:beds,id'
        ]);

        $admission = Admission::findOrFail($admissionId);
        $bed = Bed::findOrFail($request->bed_id);

        if ($bed->status !== 'Available') {
            return back()->withErrors(['bed_id' => 'Selected bed is not available.']);
        }

        DB::transaction(function () use ($admission, $bed) {
            $admission->update([
                'bed_id' => $bed->id,
                'status' => 'Admitted' // Officially admitted now
            ]);

            $bed->update(['status' => 'Occupied']);
        });

        return back()->with('success', 'Bed assigned and patient officially admitted.');
    }

    /**
     * Patient Dashboard (IPD Cockpit)
     */
    public function dashboard($admissionId)
    {
        $admission = Admission::with(['patient', 'bed', 'admittingDoctor'])
            ->findOrFail($admissionId);

        $vitals = Vital::where('patient_id', $admission->patient_id)
            ->latest()
            ->take(5)
            ->get();

        $labs = OrderItem::whereHas('order', function($q) use ($admission) {
                $q->where('patient_id', $admission->patient_id);
            })
            ->whereHas('service', function($q) {
                $q->where('department', 'Laboratory')
                  ->orWhere('department', 'Lab');
            })
            ->with(['service'])
            ->latest()
            ->take(10)
            ->get();

        $notes = NursingNote::where('admission_id', $admission->id)
            ->with('user')
            ->latest()
            ->get();

        $unpaidBillsCount = Bill::where('patient_id', $admission->patient_id)->where('status', 'Unpaid')->count();
        $pendingOrdersCount = OrderItem::whereHas('order', function($q) use ($admission) {
                $q->where('patient_id', $admission->patient_id);
            })->whereIn('status', ['Pending', 'Ordered', 'Processing', 'In-Progress'])->count();

        return Inertia::render('IPD/PatientDashboard', [
            'admission' => $admission,
            'vitals' => $vitals,
            'labs' => $labs,
            'notes' => $notes,
            'checklist' => [
                'unpaid_bills' => $unpaidBillsCount,
                'pending_orders' => $pendingOrdersCount,
            ]
        ]);
    }

    /**
     * Discharge patient & Auto-Bill Bed Stay.
     */
    public function discharge($admissionId)
    {
        $admission = Admission::with('bed')->findOrFail($admissionId);

        // Checklist Safety Guard
        $hasUnpaid = Bill::where('patient_id', $admission->patient_id)->where('status', 'Unpaid')->exists();
        if ($hasUnpaid) {
             return back()->withErrors(['discharge' => 'Cannot discharge patient. All bills must be paid or settled first.']);
        }

        DB::transaction(function () use ($admission) {

            // 1. Update Admission Status
            $admission->update([
                'status' => 'Discharged',
                'discharge_time' => now(),
            ]);

            // 2. Auto-Bill for Overnight Stays
            // Calculate days stayed (Minimum 1 day)
            $daysStayed = max(1, Carbon::parse($admission->admission_time)->diffInDays(now()));

            // Create or fetch the Master Service for Bed Stays
            $bedService = Service::firstOrCreate(
                ['name' => 'IPD Overnight Bed Stay'],
                ['price' => 150.00, 'department' => 'IPD', 'code' => 'IPD001', 'status' => 'Active']
            );

            // Find an active unpaid bill for this patient, or create a new one
            $bill = Bill::firstOrCreate(
                ['patient_id' => $admission->patient_id, 'status' => 'Unpaid'],
                ['created_by_user_id' => Auth::id(), 'total_amount' => 0]
            );

            $totalBedCost = $daysStayed * $bedService->price;

            // Attach the fee to the bill
            $bill->items()->create([
                'service_id' => $bedService->id,
                'quantity' => $daysStayed,
                'unit_price' => $bedService->price,
                'amount' => $totalBedCost,
                'total_price' => $totalBedCost,
            ]);

            // Update the bill total
            $bill->increment('total_amount', $totalBedCost);

            // 3. Mark old bed for cleaning (Housekeeping workflow)
            $admission->bed->update(['status' => 'Cleaning']);
        });

        return redirect()->route('ipd.index')->with('success', 'Patient discharged. Bed fee auto-billed and bed flagged for cleaning.');
    }
}
