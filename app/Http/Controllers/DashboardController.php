<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\User;
use App\Services\BedOccupancyPredictor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the main application dashboard.
     */
    public function __invoke(Request $request): Response|\Illuminate\Http\RedirectResponse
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

        // --- DASHBOARD DATE FILTER ---
        $period = $request->get('period', 'today');
        $startDate = now()->startOfDay();
        $endDate = now()->endOfDay();

        switch ($period) {
            case 'yesterday':
                $startDate = now()->subDay()->startOfDay();
                $endDate = now()->subDay()->endOfDay();
                break;
            case 'week': // Last 7 Days
                $startDate = now()->subDays(7)->startOfDay();
                break;
            case 'month': // This Month
                $startDate = now()->startOfMonth();
                break;
            case 'custom':
                if ($request->has('start_date') && $request->has('end_date')) {
                    $startDate = \Carbon\Carbon::parse($request->get('start_date'))->startOfDay();
                    $endDate = \Carbon\Carbon::parse($request->get('end_date'))->endOfDay();
                }
                break;
        }

        $stats = [];
        $stats['current_period'] = $period; // Pass back to frontend
        $stats['start_date'] = $startDate->toDateString(); // Pass to FE
        $stats['end_date'] = $endDate->toDateString(); // Pass to FE
        $role = str_replace(' ', '_', strtolower($user->role));

        if (in_array($role, ['doctor', 'clinician'])) {
            // -- DOCTOR VIEW --
            $stats['total_patients'] = Patient::whereHas('appointments', function($q) use ($user, $startDate, $endDate) {
                $q->where('clinician_id', $user->id)
                  ->whereBetween('appointment_time', [$startDate, $endDate]);
            })->count();

            $stats['upcoming_appointments'] = Appointment::where('clinician_id', $user->id)
                ->whereBetween('appointment_time', [$startDate, $endDate])
                ->where('status', '!=', 'Cancelled')
                ->count();

            $stats['pending_lab_orders'] = OrderItem::where('status', 'Pending')
                ->whereHas('order', fn($q) => $q->where('doctor_id', $user->id))
                ->whereHas('service', fn($q) => $q->where('department', 'Laboratory'))
                ->whereBetween('created_at', [$startDate, $endDate])
                ->count();

            $stats['pending_pharmacy_orders'] = OrderItem::where('status', 'Pending')
                ->whereHas('order', fn($q) => $q->where('doctor_id', $user->id))
                ->whereHas('service', fn($q) => $q->where('department', 'Pharmacy'))
                ->whereBetween('created_at', [$startDate, $endDate])
                ->count();

            $stats['visits_trend'] = Appointment::where('clinician_id', $user->id)
                ->where('appointment_time', '>=', now()->subDays(30))
                ->where('status', '!=', 'Cancelled')
                ->selectRaw('DATE(appointment_time) as date, COUNT(*) as total')
                ->groupBy('date')
                ->orderBy('date', 'asc')
                ->get()
                ->pluck('total', 'date')
                ->toArray();

        } elseif ($role === 'nurse') {
            // -- NURSE VIEW --
            $stats['active_patients'] = \App\Models\Admission::where('status', 'Admitted')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->count();
            
            $stats['emergency_active'] = \App\Models\EmergencyVisit::whereNull('discharge_time')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->count();
            
            $stats['wards_occupancy'] = \App\Models\Bed::join('wards', 'beds.ward_id', '=', 'wards.id')
                ->select('wards.name as ward_name')
                ->selectRaw('COUNT(beds.id) as total_beds')
                ->selectRaw('SUM(CASE WHEN beds.status != "Available" THEN 1 ELSE 0 END) as occupied_beds')
                ->groupBy('wards.name')
                ->get()
                ->toArray();

        } elseif (in_array($role, ['lab', 'lab_technician', 'laboratory', 'admin', 'super_admin'])) {
            // -- LAB VIEW (Now shared with Admin) --
            $stats['pending_lab_orders'] = OrderItem::where('status', 'Pending')
                ->whereHas('service', fn($q) => $q->where('department', 'Laboratory'))
                ->whereBetween('created_at', [$startDate, $endDate])
                ->count();
                
            $stats['collected_samples'] = OrderItem::where('status', 'Sample Collected')
                ->whereHas('service', fn($q) => $q->where('department', 'Laboratory'))
                ->whereBetween('created_at', [$startDate, $endDate])
                ->count();
                
            $stats['pending_verification'] = OrderItem::where('status', 'Result Ready')
                ->whereHas('service', fn($q) => $q->where('department', 'Laboratory'))
                ->whereBetween('created_at', [$startDate, $endDate])
                ->count();
                
            $stats['completed_tests'] = OrderItem::where('status', 'Completed')
                ->whereHas('service', fn($q) => $q->where('department', 'Laboratory'))
                ->whereBetween('created_at', [$startDate, $endDate])
                ->count();
            
            // Re-add generic Admin stats if Admin
            if (in_array($role, ['admin', 'super_admin'])) {
                $stats['total_patients'] = Patient::whereBetween('created_at', [$startDate, $endDate])->count();
                $stats['upcoming_appointments'] = Appointment::whereBetween('appointment_time', [$startDate, $endDate])->where('status', '!=', 'Cancelled')->count();
                $stats['pending_pharmacy_orders'] = OrderItem::where('status', 'Pending')->whereHas('service', fn($q) => $q->where('department', 'Pharmacy'))->whereBetween('created_at', [$startDate, $endDate])->count();
            }
        }

        // --- GLOBAL INVENTORY ALERTS (For Admin/Analytics Dashboard widgets) ---
        $stats['low_stock_count'] = \App\Models\InventoryItem::where('quantity_in_stock', '>', 0)
            ->whereColumn('quantity_in_stock', '<=', 'reorder_level')
            ->count();

        $stats['out_of_stock_count'] = \App\Models\InventoryItem::where('quantity_in_stock', '<=', 0)->count();

        $stats['expiring_soon_count'] = \App\Models\InventoryItem::whereNotNull('expiry_date')
            ->where('expiry_date', '>=', now())
            ->where('expiry_date', '<=', now()->addDays(30))
            ->count();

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

        // --- BED OCCUPANCY PREDICTION (Admin & Nurse views) ---
        $bedPrediction = null;
        if (in_array($role, ['admin', 'superadmin', 'nurse', 'clerk', 'reception'])) {
            try {
                $bedPrediction = (new BedOccupancyPredictor())->predict();
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning('BedOccupancyPredictor error: ' . $e->getMessage());
            }
        }

        // --- AUDIT TRAIL (Latest Actions) ---
        $recentAuditLogs = AuditLog::with('user')
            ->orderBy('created_at', 'desc')
            ->take(8)
            ->get();

        return Inertia::render('Dashboard', [
            'stats'                    => $stats,
            'upcomingAppointmentsList' => $upcomingAppointmentsList,
            'bedPrediction'            => $bedPrediction,
            'recentAuditLogs'          => $recentAuditLogs,
        ]);
    }
}
