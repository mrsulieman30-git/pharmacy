<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the main application dashboard.
     */
    public function __invoke(): Response|\Illuminate\Http\RedirectResponse
    {
        $user = Auth::user();

        // 1. Redirect Patients
        if ($user->role === 'patient') {
            return redirect()->route('portal.dashboard');
        }

        // 2. Redirect External Lab Partners
        if ($user->role === 'external_lab') {
            return redirect()->route('lab-partner.portal');
        }

        // 3. Redirect Lab Techs (Fix for Lab Role seeing Doctor Dashboard)
        if ($user->role === 'lab') {
            return redirect()->route('lab.index');
        }

        // Redirect other specialized roles
        if ($user->role === 'pharmacy') return redirect()->route('pharmacy.index');
        if ($user->role === 'radiology') return redirect()->route('radiology.index');
        if ($user->role === 'ot_manager') return redirect()->route('ot.index');

        // 4. Dashboard Stats Logic
        $stats = [];

        if ($user->role === 'doctor' || $user->role === 'Doctor' || $user->role === 'clinician') {
            // -- DOCTOR VIEW: SCOPED DATA --

            // Total Patients: Only unique patients seen by this doctor
            $stats['total_patients'] = Patient::whereHas('appointments', function($q) use ($user) {
                $q->where('clinician_id', $user->id);
            })->count();

            // Upcoming Appointments: Only for this doctor
            $stats['upcoming_appointments'] = Appointment::where('clinician_id', $user->id)
                ->whereDate('appointment_time', now()->toDateString())
                ->where('status', '!=', 'Cancelled')
                ->count();

            // Pending Lab Orders: Only orders requested by this doctor
            $stats['pending_lab_orders'] = OrderItem::where('status', 'Pending')
                ->whereHas('order', fn($q) => $q->where('doctor_id', $user->id))
                ->whereHas('service', fn($q) => $q->where('department', 'Laboratory'))
                ->count();

            // Pending Pharmacy Orders: Only orders requested by this doctor
            $stats['pending_pharmacy_orders'] = OrderItem::where('status', 'Pending')
                ->whereHas('order', fn($q) => $q->where('doctor_id', $user->id))
                ->whereHas('service', fn($q) => $q->where('department', 'Pharmacy'))
                ->count();

        } else {
            // -- ADMIN/CLERK VIEW: GLOBAL DATA --

            $stats['total_patients'] = Patient::count();

            $stats['upcoming_appointments'] = Appointment::where('appointment_time', '>=', now())
                ->where('status', '!=', 'Cancelled')
                ->count();

            $stats['pending_lab_orders'] = OrderItem::where('status', 'Pending')
                ->whereHas('service', fn($q) => $q->where('department', 'Laboratory'))
                ->count();

            $stats['pending_pharmacy_orders'] = OrderItem::where('status', 'Pending')
                ->whereHas('service', fn($q) => $q->where('department', 'Pharmacy'))
                ->count();
        }

        $upcomingAppointmentsList = [];
        if ($user->role === 'doctor' || $user->role === 'Doctor' || $user->role === 'clinician') {
             $upcomingAppointmentsList = Appointment::with(['patient', 'clinic'])
                ->where('clinician_id', $user->id)
                ->whereDate('appointment_time', now()->toDateString())
                ->where('status', '!=', 'Cancelled')
                ->orderBy('appointment_time', 'asc')
                ->take(10)
                ->get();
        }

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'upcomingAppointmentsList' => $upcomingAppointmentsList,
        ]);
    }
}
