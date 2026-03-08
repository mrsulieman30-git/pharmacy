<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Vital;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class VitalController extends Controller
{
    /**
     * Show the form for creating vitals.
     * Supports both Appointment context (Outpatient) and Patient context (IPD/Direct).
     */
    public function create(Request $request): Response
    {
        $patient = null;
        $appointment = null;

        // Context 1: Called via Appointment route (Outpatient)
        if ($request->route('appointment')) {
            $appointmentId = $request->route('appointment') instanceof Appointment
                ? $request->route('appointment')->id
                : $request->route('appointment');

            $appointment = Appointment::with('patient')->findOrFail($appointmentId);
            $patient = $appointment->patient;
        }
        // Context 2: Called via Patient route (IPD/Direct)
        else if ($request->route('patient')) {
            $patientId = $request->route('patient') instanceof Patient
                ? $request->route('patient')->id
                : $request->route('patient');

            // Load currentAdmission to help frontend with "Back" button logic
            $patient = Patient::with('currentAdmission')->findOrFail($patientId);
        }

        // Retrieve recent history for context
        $history = $patient
            ? $patient->vitals()->latest()->take(5)->get()
            : [];

        // Render the View
        return Inertia::render('IPD/Clinical/Vitals/Create', [
            'patient' => $patient,
            'appointment' => $appointment, // Null if IPD/Direct
            'history' => $history,
        ]);
    }

    /**
     * Store vitals for a specific Appointment (Outpatient).
     */
    public function store(Request $request, Appointment $appointment)
    {
        return $this->processVitalStorage($request, $appointment->patient, $appointment);
    }

    /**
     * Store vitals for a generic Patient (IPD/Direct).
     */
    public function storeGeneric(Request $request, Patient $patient)
    {
        return $this->processVitalStorage($request, $patient, null);
    }

    /**
     * Shared logic to validate, store, check abnormalities, and redirect.
     */
    private function processVitalStorage(Request $request, Patient $patient, ?Appointment $appointment)
    {
        // 1. Strict Validation
        // Matches standard DB columns. 'weight' & 'height' are standard; 'weight_kg' kept for compatibility if needed.
        $validated = $request->validate([
            'weight' => 'nullable|numeric|min:0|max:500',
            'height' => 'nullable|numeric|min:0|max:300',
            'bp_systolic' => 'nullable|integer|min:0|max:300',
            'bp_diastolic' => 'nullable|integer|min:0|max:200',
            'heart_rate' => 'nullable|integer|min:0|max:300',
            'temperature_celsius' => 'nullable|numeric|min:30|max:45',
            'oxygen_saturation' => 'nullable|integer|min:0|max:100',
            'respiratory_rate' => 'nullable|integer|min:0|max:100',
            'notes' => 'nullable|string|max:1000',
        ]);

        // 2. Prepare Data
        $data = array_merge($validated, [
            'patient_id' => $patient->id,
            'appointment_id' => $appointment ? $appointment->id : null,
            'recorded_by_user_id' => Auth::id(), // Captures the logged-in user
            'recorded_at' => now(),
        ]);

        // 3. Create Record
        Vital::create($data);

        // 4. Abnormality Check
        $warnings = $this->checkAbnormalities($validated);
        $message = 'Vitals recorded successfully.';
        $type = 'success';

        if (!empty($warnings)) {
            $message = 'Vitals saved. Warning: Abnormal values detected for ' . implode(', ', $warnings);
            $type = 'warning';
        }

        // 5. Smart Redirection Logic
        $user = Auth::user();

        // Scenario A: IPD Patient (Admitted) -> Redirect to Cockpit
        // We check if the patient has an active admission.
        $admission = $patient->currentAdmission ?? Admission::where('patient_id', $patient->id)
            ->where('status', 'Admitted')
            ->latest()
            ->first();

        if ($admission) {
            return redirect()->route('ipd.patient.dashboard', $admission->id)
                ->with($type, $message);
        }

        // Scenario B: Appointment Context -> Redirect to Consultation
        // The user specifically requested that after saving vitals from consultation page,
        // they are redirected BACK to the same consultation page.
        if ($appointment) {
            // Keep appointment status Active/In Progress. Do not finish it here.
            if ($appointment->status === 'Scheduled') {
                $appointment->update(['status' => 'In Progress']);
            }

            return redirect()->route('consultation.create', $appointment->id)
                ->with($type, $message);
        }

        // Scenario D: Default Fallback -> Patient Profile
        return redirect()->route('patients.show', $patient->id)->with($type, $message);
    }

    /**
     * Logic to detect critical vitals.
     */
    private function checkAbnormalities($data)
    {
        $alerts = [];

        // Blood Pressure
        if (isset($data['bp_systolic']) && ($data['bp_systolic'] > 140 || $data['bp_systolic'] < 90)) $alerts[] = 'BP (Sys)';
        if (isset($data['bp_diastolic']) && ($data['bp_diastolic'] > 90 || $data['bp_diastolic'] < 60)) $alerts[] = 'BP (Dia)';

        // Heart Rate
        if (isset($data['heart_rate']) && ($data['heart_rate'] > 100 || $data['heart_rate'] < 60)) $alerts[] = 'Heart Rate';

        // Temperature
        if (isset($data['temperature_celsius']) && ($data['temperature_celsius'] > 37.5 || $data['temperature_celsius'] < 36.0)) $alerts[] = 'Temp';

        // SpO2
        if (isset($data['oxygen_saturation']) && $data['oxygen_saturation'] < 95) $alerts[] = 'SpO2';

        return $alerts;
    }
}
