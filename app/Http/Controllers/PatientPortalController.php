<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Appointment;
use App\Models\Bill;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class PatientPortalController extends Controller
{
    public function dashboard(): Response
    {
        $user = Auth::user();
        // Find patient record linked to this user (by email usually, or created_by relationship if strict)
        // Assuming email linkage for now
        $patient = Patient::where('email', $user->email)->first();

        if (!$patient) {
            // Fallback if no patient record matches the user (Should not happen in normal flow)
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
            ->where('status', '!=', 'Paid')
            ->latest()
            ->get();

        return Inertia::render('Portal/Dashboard', [
            'patient' => $patient,
            'appointments' => $appointments,
            'bills' => $bills,
        ]);
    }

    public function appointments(): Response
    {
        $user = Auth::user();
        $patient = Patient::where('email', $user->email)->firstOrFail();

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
        $user = Auth::user();
        $patient = Patient::where('email', $user->email)->firstOrFail();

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
        $clinicians = User::where('role', 'clinician')->orWhere('role', 'doctor')->get(['id', 'name']);

        // Get booked slots for basic checking (optional)
        $appointments = Appointment::where('appointment_time', '>=', now())
            ->get(['id', 'appointment_time', 'clinician_id'])
            ->map(function($a) {
                return [
                    'id' => $a->id,
                    'datetime' => $a->appointment_time,
                    'clinician_id' => $a->clinician_id,
                    'patient_name' => 'Reserved' // Privacy
                ];
            });

        return Inertia::render('Portal/RequestAppointment', [
            'clinicians' => $clinicians,
            'appointments' => $appointments
        ]);
    }
}
