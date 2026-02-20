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
        $user = Auth::user();
        return Patient::where('email', $user->email)->firstOrFail();
    }

    public function dashboard(): Response
    {
        $user = Auth::user();
        $patient = Patient::where('email', $user->email)->first();

        if (!$patient) {
             return Inertia::render('Portal/Dashboard', [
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
            ->with('results.labTest')
            ->latest()
            ->take(3)
            ->get();

        return Inertia::render('Portal/Dashboard', [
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

        return Inertia::render('Portal/MyAppointments', [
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

        return Inertia::render('Portal/MyBills', [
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

        return Inertia::render('Portal/RequestAppointment', [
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
            ->with(['results.labTest', 'results.verifiedBy'])
            ->latest()
            ->paginate(10);

        return Inertia::render('Portal/MyLabResults', [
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

        return Inertia::render('Portal/MyPrescriptions', [
            'prescriptions' => $prescriptions
        ]);
    }
}
