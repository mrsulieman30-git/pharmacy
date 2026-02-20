<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Bed;
use App\Models\NursingNote;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\User;
use App\Models\Vital;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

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
            'bed_id' => 'required|exists:beds,id',
            'patient_id' => 'required|exists:patients,id',
            'admitting_doctor_id' => 'required|exists:users,id',
            'reason_for_admission' => 'required|string',
        ]);

        $bed = Bed::findOrFail($validated['bed_id']);

        if ($bed->status !== 'Available') {
            return back()->withErrors(['bed_id' => 'This bed is not available.'])->withInput();
        }

        DB::transaction(function () use ($validated, $bed) {
            Admission::create([
                'patient_id' => $validated['patient_id'],
                'bed_id' => $validated['bed_id'],
                'admitting_doctor_id' => $validated['admitting_doctor_id'],
                'reason_for_admission' => $validated['reason_for_admission'],
                'admission_time' => now(),
                'status' => 'Admitted',
            ]);

            $bed->update(['status' => 'Occupied']);
        });

        return redirect()->route('ipd.index')->with('success', 'Patient admitted successfully.');
    }

    /**
     * Patient Dashboard (IPD Cockpit)
     * Updated to correctly fetch Labs, Vitals, and Notes
     */
    public function dashboard($admissionId)
    {
        // 1. Eager load Patient, Bed, and Doctor to prevent "Prop missing" errors
        $admission = Admission::with(['patient', 'bed', 'admittingDoctor'])
            ->findOrFail($admissionId);

        // 2. Fetch Vitals (Latest 5)
        // Ensures the Vitals tab has data immediately
        $vitals = Vital::where('patient_id', $admission->patient_id)
            ->latest()
            ->take(5)
            ->get();

        // 3. Fetch Lab Orders (Match 'labs' prop in Vue)
        // Fetches items belonging to the 'Laboratory' department
        $labs = OrderItem::whereHas('order', function($q) use ($admission) {
                $q->where('patient_id', $admission->patient_id);
            })
            ->whereHas('service', function($q) {
                $q->where('department', 'Laboratory')
                  ->orWhere('department', 'Lab');
            })
            ->with(['service']) // Eager load service name so it shows in the list
            ->latest()
            ->take(10)
            ->get();

        // 4. Fetch Nursing Notes (Match 'notes' prop in Vue)
        // Eager load the 'user' relationship so we see WHO wrote the note
        $notes = NursingNote::where('admission_id', $admission->id)
            ->with('user')
            ->latest()
            ->get();

        return Inertia::render('IPD/PatientDashboard', [
            'admission' => $admission,
            'vitals' => $vitals,
            'labs' => $labs,
            'notes' => $notes,
            // 'meds' are fetched via API in the Vue component (loadMar), so we don't need to pass them here.
        ]);
    }

    /**
     * Discharge patient.
     */
    public function discharge($admissionId)
    {
        DB::transaction(function () use ($admissionId) {
            $admission = Admission::findOrFail($admissionId);

            $admission->update([
                'status' => 'Discharged',
                'discharge_time' => now(),
            ]);

            $admission->bed->update(['status' => 'Available']);
        });

        return redirect()->route('ipd.index')->with('success', 'Patient discharged successfully.');
    }
}
