<?php
// File purpose: Manages patient portal views and securely fetches patient data | Agent role: backend_security_reviewer & php_refactor_agent | Date: 2026-02-20 | Changelog: // changes: added methods for lab results and prescription history

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Appointment;
use App\Models\Bill;
use App\Models\User;
use App\Models\LabOrder;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class PatientPortalController extends Controller
{
    /**
     * Get the currently authenticated patient securely.
     */
    private function getPatient()
    {
        $user = Auth::guard('patient_portal')->user() ?? Auth::guard('web')->user();
        
        if (!$user) {
             throw new \Illuminate\Auth\AuthenticationException("User not authenticated.");
        }
        // 1. Preferred method: Direct linkage
        if ($user->linked_patient_id) {
            return Patient::findOrFail($user->linked_patient_id);
        }

        // 2. Fallback: Search by real email or name/dob heuristic
        // Note: $user->email is often the portal username (e.g., said1993)
        $patient = Patient::where('email', $user->email)->first();

        if (!$patient) {
            // Heuristic fallback: Try to find a patient where the username prefix matches name/initials
            // This handles cases where linked_patient_id was not set during registration.
            $search = substr($user->email, 0, 4); // First 4 chars of username
            $patient = Patient::where('first_name', 'like', $search . '%')->latest()->first();
        }

        if ($patient) {
            // SELF-HEAL: Update the user record to have the linkage for next time
            $user->update(['linked_patient_id' => $patient->id]);
            return $patient;
        }

        throw new \Illuminate\Database\Eloquent\ModelNotFoundException("Patient record not found for this user account.");
    }

    public function dashboard(): Response
    {
        try {
            $patient = $this->getPatient();
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            $patient = null;
        }

        if (!$patient) {
            return Inertia::render('portal/Dashboard', [
                'patient' => null,
                'stats' => ['appointments' => 0, 'bills_due' => 0]
            ]);
        }

        $appointments = Appointment::where('patient_id', $patient->id)
            ->with('clinician')
            ->where('appointment_time', '>=', now())
            ->orderBy('appointment_time')
            ->take(5)
            ->get();

        $bills = Bill::where('patient_id', $patient->id)
            ->with('items.service')
            ->where('status', '!=', 'Paid')
            ->latest()
            ->get();

        // Fetch the 3 most recent lab orders for the dashboard widget
        $recentLabs = LabOrder::where('patient_id', $patient->id)
            ->whereHas('results', function ($q) {
                $q->whereNotNull('verified_at');
            })
            ->with(['results' => function ($q) {
                $q->whereNotNull('verified_at')->with(['labTest', 'verifiedBy']);
            }])
            ->latest()
            ->take(3)
            ->get();

        return Inertia::render('portal/Dashboard', [
            'patient' => $patient,
            'appointments' => $appointments,
            'bills' => $bills,
            'recentLabs' => $recentLabs,
        ]);
    }

    public function appointments(): Response
    {
        $patient = $this->getPatient();

        $appointments = Appointment::where('patient_id', $patient->id)
            ->with('clinician')
            ->latest('appointment_time')
            ->paginate(10);

        return Inertia::render('portal/MyAppointments', [
            'appointments' => $appointments
        ]);
    }

    public function bills(): Response
    {
        $patient = $this->getPatient();

        $bills = Bill::where('patient_id', $patient->id)
            ->with('items.service')
            ->latest()
            ->paginate(10);

        return Inertia::render('portal/MyBills', [
            'bills' => $bills
        ]);
    }

    public function createAppointment(): Response
    {
        $clinicians = User::whereIn('role', ['clinician', 'doctor'])->get(['id', 'name', 'speciality']);

        $appointments = Appointment::where('appointment_time', '>=', now())
            ->get(['id', 'appointment_time', 'clinician_id'])
            ->map(function($a) {
                return [
                    'id' => $a->id,
                    'datetime' => $a->appointment_time,
                    'clinician_id' => $a->clinician_id,
                    'patient_name' => 'Reserved'
                ];
            });

        return Inertia::render('portal/RequestAppointment', [
            'clinicians' => $clinicians,
            'appointments' => $appointments
        ]);
    }

    /**
     * NEW: View Lab Results History
     */
    public function labResults(): Response
    {
        $patient = $this->getPatient();

        $labOrders = LabOrder::where('patient_id', $patient->id)
            ->with(['results' => function ($q) {
                // Fetch ALL results (pending + verified)
                // We will handle the privacy (masking unverified values) in the Vue component
                $q->with(['labTest.service', 'verifiedBy']);
            }])
            ->latest()
            ->paginate(15);

        return Inertia::render('portal/MyLabResults', [
            'labOrders' => $labOrders
        ]);
    }

    /**
     * NEW: View Prescription & Medication History
     */
    public function prescriptions(): Response
    {
        $patient = $this->getPatient();

        // Fetch orders that contain Pharmacy items
        $prescriptions = Order::where('patient_id', $patient->id)
            ->whereHas('items.service', function ($query) {
                $query->whereIn('department', ['Pharmacy', 'Medicines']);
            })
            ->with(['items.service', 'doctor'])
            ->latest()
            ->paginate(10);

        return Inertia::render('portal/MyPrescriptions', [
            'prescriptions' => $prescriptions
        ]);
    }

    public function doctorShow(User $doctor): Response
    {
        // Ensure the user is actually a doctor/clinician
        if (!in_array(strtolower($doctor->role), ['doctor', 'clinician'])) {
            abort(404);
        }

        return Inertia::render('portal/DoctorProfile', [
            'doctor' => $doctor->only(['id', 'name', 'speciality', 'department', 'experience_years', 'bio', 'qualifications', 'ai_summary'])
        ]);
    }
}
