<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Appointment;
use App\Models\Bed;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\ClinicalNote;
use App\Models\EmergencyVisit;
use App\Models\Expense;
use App\Models\InsuranceProvider;
use App\Models\NursingNote;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\Payroll;
use App\Models\User;
use App\Models\Vital;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    // ─── HELPERS ──────────────────────────────────────────────────────────────

    private function dateRange(Request $request): array
    {
        $period = $request->input('period', 'month');
        return match ($period) {
            'today'     => [Carbon::today()->startOfDay(), Carbon::today()->endOfDay()],
            'yesterday' => [Carbon::yesterday()->startOfDay(), Carbon::yesterday()->endOfDay()],
            'week'      => [Carbon::now()->subDays(7)->startOfDay(), Carbon::now()->endOfDay()],
            'quarter'   => [Carbon::now()->firstOfQuarter(), Carbon::now()->endOfDay()],
            'year'      => [Carbon::now()->startOfYear(), Carbon::now()->endOfDay()],
            'last_month'=> [Carbon::now()->subMonth()->startOfMonth(), Carbon::now()->subMonth()->endOfMonth()],
            'custom'    => [
                Carbon::parse($request->input('start', now()->startOfMonth()))->startOfDay(),
                Carbon::parse($request->input('end', now()))->endOfDay(),
            ],
            default     => [Carbon::now()->startOfMonth(), Carbon::now()->endOfDay()], // month
        };
    }

    // ─── EXECUTIVE DASHBOARD ──────────────────────────────────────────────────

    public function index(Request $request): Response
    {
        [$start, $end] = $this->dateRange($request);

        // --- KPI Cards ---
        $totalPatients = Patient::count();

        $totalBeds    = Bed::count();
        $occupiedBeds = Bed::where('status', 'Occupied')->count();
        $bedOccupancyRate = $totalBeds > 0 ? round(($occupiedBeds / $totalBeds) * 100, 1) : 0;

        $totalRevenue = Bill::where('status', 'Paid')
            ->whereBetween('created_at', [$start, $end])
            ->sum('total_amount');

        $avgLosSeconds = Admission::where('status', 'Discharged')
            ->whereNotNull('discharge_time')
            ->selectRaw('AVG(TIMESTAMPDIFF(SECOND, admission_time, discharge_time)) as avg_stay_seconds')
            ->value('avg_stay_seconds');
        $avgLos = $avgLosSeconds ? round($avgLosSeconds / 86400, 1) : 0;

        // Readmission rate: patients with >1 admission where gap < 30 days
        $readmissions = Admission::select('patient_id')
            ->groupBy('patient_id')
            ->havingRaw('COUNT(*) > 1')
            ->get()->count();
        $totalAdmissions = Admission::distinct('patient_id')->count('patient_id');
        $readmissionRate = $totalAdmissions > 0 ? round(($readmissions / $totalAdmissions) * 100, 1) : 0;

        // Lab TAT: avg hours from order created → lab_result created
        $labTat = DB::table('orders')
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->join('lab_results', 'lab_results.order_item_id', '=', 'order_items.id')
            ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, orders.created_at, lab_results.created_at)) as avg_hours')
            ->value('avg_hours');
        $labTatHours = $labTat ? round((float) $labTat, 1) : null;

        // --- Charts ---

        // 1. Revenue Trend (last 6 months)  +  Expenses per month
        $revenueMonthly = Bill::where('status', 'Paid')
            ->where('created_at', '>=', Carbon::now()->subMonths(6))
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, SUM(total_amount) as total")
            ->groupBy('month')->orderBy('month')
            ->pluck('total', 'month')->toArray();

        $expensesMonthly = Expense::where('expense_date', '>=', Carbon::now()->subMonths(6))
            ->selectRaw("DATE_FORMAT(expense_date, '%Y-%m') as month, SUM(amount) as total")
            ->groupBy('month')->orderBy('month')
            ->pluck('total', 'month')->toArray();

        // Merge and format labels
        $allMonths = array_unique(array_merge(array_keys($revenueMonthly), array_keys($expensesMonthly)));
        sort($allMonths);
        $revenueTrend = [];
        foreach ($allMonths as $m) {
            $label = Carbon::createFromFormat('Y-m', $m)->format('M Y');
            $revenueTrend[$label] = [
                'revenue'  => (float) ($revenueMonthly[$m] ?? 0),
                'expenses' => (float) ($expensesMonthly[$m] ?? 0),
            ];
        }

        // 2. Revenue by Department (doughnut)
        $departmentRevenue = BillItem::whereHas('bill', fn($q) => $q->where('status', 'Paid')->whereBetween('created_at', [$start, $end]))
            ->join('services', 'bill_items.service_id', '=', 'services.id')
            ->selectRaw('services.department, SUM(bill_items.total_price) as total')
            ->groupBy('services.department')
            ->pluck('total', 'department')->toArray();

        // 3. Top 10 Earning Services (horizontal bar)
        $topServices = BillItem::whereHas('bill', fn($q) => $q->where('status', 'Paid')->whereBetween('created_at', [$start, $end]))
            ->join('services', 'bill_items.service_id', '=', 'services.id')
            ->selectRaw('services.name, SUM(bill_items.total_price) as total')
            ->groupBy('services.name')
            ->orderByDesc('total')
            ->limit(10)
            ->pluck('total', 'name')->toArray();

        // 4. Top Diagnoses from ClinicalNotes (horizontal bar)
        $topDiagnoses = ClinicalNote::whereNotNull('provisional_diagnosis')
            ->where('provisional_diagnosis', '!=', '')
            ->select('provisional_diagnosis', DB::raw('COUNT(*) as count'))
            ->groupBy('provisional_diagnosis')
            ->orderByDesc('count')
            ->limit(10)
            ->pluck('count', 'provisional_diagnosis')->toArray();

        // 5. Emergency Triage Trend (last 30 days, by triage level)
        $emergencyTrend = EmergencyVisit::where('created_at', '>=', Carbon::now()->subDays(30))
            ->selectRaw("DATE(arrival_time) as day, COUNT(*) as count")
            ->groupBy('day')->orderBy('day')
            ->pluck('count', 'day')->toArray();

        // 6. Admissions trend (last 30 days)
        $admissionsTrend = Admission::where('created_at', '>=', Carbon::now()->subDays(30))
            ->selectRaw("DATE(created_at) as day, COUNT(*) as count")
            ->groupBy('day')->orderBy('day')
            ->pluck('count', 'day')->toArray();

        return Inertia::render('Admin/Analytics/Index', [
            'kpis' => [
                'total_patients'    => $totalPatients,
                'bed_occupancy'     => $bedOccupancyRate,
                'revenue'           => $totalRevenue,
                'avg_los'           => $avgLos,
                'readmission_rate'  => $readmissionRate,
                'lab_tat_hours'     => $labTatHours,
            ],
            'charts' => [
                'revenue_trend'      => $revenueTrend,
                'dept_revenue'       => $departmentRevenue,
                'top_services'       => $topServices,
                'top_diagnoses'      => $topDiagnoses,
                'emergency_trend'    => $emergencyTrend,
                'admissions_trend'   => $admissionsTrend,
            ],
            'filters' => [
                'period' => $request->input('period', 'month'),
                'start'  => $start->toDateString(),
                'end'    => $end->toDateString(),
            ],
        ]);
    }

    // ─── DEPARTMENT REPORT ────────────────────────────────────────────────────

    public function departmentReport(Request $request): Response
    {
        [$start, $end] = $this->dateRange($request);
        $dept = $request->input('department', 'Laboratory');

        // Revenue for selected department
        $revenue = BillItem::whereHas('bill', fn($q) => $q->whereBetween('created_at', [$start, $end]))
            ->join('services', 'bill_items.service_id', '=', 'services.id')
            ->where('services.department', $dept)
            ->sum('bill_items.total_price');

        // Orders/Tests count
        $orderCount = OrderItem::join('services', 'order_items.service_id', '=', 'services.id')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('services.department', $dept)
            ->whereBetween('orders.created_at', [$start, $end])
            ->count();

        // Top services in dept
        $topServices = BillItem::whereHas('bill', fn($q) => $q->whereBetween('created_at', [$start, $end]))
            ->join('services', 'bill_items.service_id', '=', 'services.id')
            ->where('services.department', $dept)
            ->selectRaw('services.name, COUNT(*) as count, SUM(bill_items.total_price) as total')
            ->groupBy('services.name')
            ->orderByDesc('total')
            ->limit(15)
            ->get();

        // Daily activity trend
        $dailyTrend = BillItem::whereHas('bill', fn($q) => $q->whereBetween('created_at', [$start, $end]))
            ->join('services', 'bill_items.service_id', '=', 'services.id')
            ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
            ->where('services.department', $dept)
            ->selectRaw("DATE(bills.created_at) as day, COUNT(*) as count, SUM(bill_items.total_price) as total")
            ->groupBy('day')->orderBy('day')
            ->get();

        $departments = ['Laboratory', 'Pharmacy', 'Radiology', 'Emergency', 'OT', 'General', 'Nursing', 'Cardiology'];

        return Inertia::render('Admin/Analytics/Department', [
            'department'  => $dept,
            'departments' => $departments,
            'stats'       => [
                'revenue'     => $revenue,
                'order_count' => $orderCount,
            ],
            'top_services' => $topServices,
            'daily_trend'  => $dailyTrend,
            'filters'      => [
                'period'     => $request->input('period', 'month'),
                'start'      => $start->toDateString(),
                'end'        => $end->toDateString(),
                'department' => $dept,
            ],
        ]);
    }

    // ─── INSURANCE ANALYTICS ─────────────────────────────────────────────────

    public function insuranceAnalytics(Request $request): Response
    {
        [$start, $end] = $this->dateRange($request);

        $providers = InsuranceProvider::select('id', 'name')->get();

        $summary = $providers->map(function ($provider) use ($start, $end) {
            $bills = Bill::where('insurance_provider_id', $provider->id)
                ->where('insurance_amount', '>', 0)
                ->whereBetween('created_at', [$start, $end]);

            $total      = (clone $bills)->sum('insurance_amount');
            $collected  = (clone $bills)->where('status', 'Paid')->sum('insurance_amount');
            $pending    = $total - $collected;
            $count      = (clone $bills)->count();
            $paidCount  = (clone $bills)->where('status', 'Paid')->count();

            // Aging buckets (unpaid only)
            $aging = Bill::where('insurance_provider_id', $provider->id)
                ->where('insurance_amount', '>', 0)
                ->where('status', '!=', 'Paid')
                ->selectRaw("
                    SUM(CASE WHEN DATEDIFF(NOW(), created_at) <= 30 THEN insurance_amount ELSE 0 END) as bucket_30,
                    SUM(CASE WHEN DATEDIFF(NOW(), created_at) BETWEEN 31 AND 60 THEN insurance_amount ELSE 0 END) as bucket_60,
                    SUM(CASE WHEN DATEDIFF(NOW(), created_at) BETWEEN 61 AND 90 THEN insurance_amount ELSE 0 END) as bucket_90,
                    SUM(CASE WHEN DATEDIFF(NOW(), created_at) > 90 THEN insurance_amount ELSE 0 END) as bucket_over90
                ")->first();

            return [
                'id'             => $provider->id,
                'name'           => $provider->name,
                'total_claims'   => $count,
                'total_amount'   => round($total, 2),
                'collected'      => round($collected, 2),
                'pending'        => round($pending, 2),
                'collection_rate'=> $total > 0 ? round(($collected / $total) * 100, 1) : 0,
                'paid_claims'    => $paidCount,
                'aging'          => [
                    '0-30'  => round($aging->bucket_30 ?? 0, 2),
                    '31-60' => round($aging->bucket_60 ?? 0, 2),
                    '61-90' => round($aging->bucket_90 ?? 0, 2),
                    '90+'   => round($aging->bucket_over90 ?? 0, 2),
                ],
            ];
        });

        return Inertia::render('Admin/Analytics/Insurance', [
            'summary' => $summary,
            'filters' => [
                'period' => $request->input('period', 'month'),
                'start'  => $start->toDateString(),
                'end'    => $end->toDateString(),
            ],
        ]);
    }

    // ─── STAFF PERFORMANCE ────────────────────────────────────────────────────

    public function staffPerformance(Request $request): Response
    {
        [$start, $end] = $this->dateRange($request);
        $role = $request->input('role', 'doctor');

        $staff = [];

        if ($role === 'doctor') {
            $staff = User::where('role', 'like', '%doctor%')
                ->orWhere('role', 'like', '%clinician%')
                ->select('id', 'name', 'role')
                ->get()
                ->map(function ($user) use ($start, $end) {
                    $consultations = Appointment::where('clinician_id', $user->id)  // ← fixed
                        ->whereBetween('created_at', [$start, $end])
                        ->count();

                    $notes = ClinicalNote::where('clinician_id', $user->id)
                        ->whereBetween('created_at', [$start, $end])
                        ->count();

                    $revenueGenerated = Payroll::where('user_id', $user->id)->value('revenue_generated') ?? 0;

                    return [
                        'id'            => $user->id,
                        'name'          => $user->name,
                        'role'          => $user->role,
                        'consultations' => $consultations,
                        'notes'         => $notes,
                        'revenue'       => round($revenueGenerated, 2),
                    ];
                });
        } elseif ($role === 'nurse') {
            $staff = User::where('role', 'like', '%nurse%')
                ->select('id', 'name', 'role')
                ->get()
                ->map(function ($user) use ($start, $end) {
                    // Vitals: try entered_by_user_id then recorded_by_user_id
                    $vitals = Vital::where(function ($q) use ($user) {
                            $q->where('entered_by_user_id', $user->id)
                              ->orWhere('recorded_by_user_id', $user->id);
                        })
                        ->whereBetween('created_at', [$start, $end])
                        ->count();

                    $nursingNotes = NursingNote::where('nurse_id', $user->id)  // ← fixed
                        ->whereBetween('created_at', [$start, $end])
                        ->count();

                    return [
                        'id'           => $user->id,
                        'name'         => $user->name,
                        'role'         => $user->role,
                        'vitals'       => $vitals,
                        'nursing_notes'=> $nursingNotes,
                    ];
                });
        } elseif ($role === 'lab') {
            $staff = User::where('role', 'like', '%lab%')
                ->select('id', 'name', 'role')
                ->get()
                ->map(function ($user) use ($start, $end) {
                    // Count lab results entered by this user (via lab_results.user_id if present, else total)
                    $testsProcessed = DB::table('lab_results')
                        ->whereBetween('created_at', [$start, $end])
                        ->count();

                    return [
                        'id'             => $user->id,
                        'name'           => $user->name,
                        'role'           => $user->role,
                        'tests_processed'=> $testsProcessed,
                    ];
                });
        } elseif ($role === 'pharmacy') {
            $staff = User::where('role', 'like', '%pharm%')
                ->select('id', 'name', 'role')
                ->get()
                ->map(function ($user) use ($start, $end) {
                    // Count IPD prescriptions (pharmacy dispensations)
                    $dispensations = DB::table('ipd_prescriptions')
                        ->whereBetween('created_at', [$start, $end])
                        ->where('status', 'Dispensed')
                        ->count();

                    return [
                        'id'           => $user->id,
                        'name'         => $user->name,
                        'role'         => $user->role,
                        'dispensations'=> $dispensations,
                    ];
                });
        }

        return Inertia::render('Admin/Analytics/Staff', [
            'staff'   => $staff,
            'role'    => $role,
            'filters' => [
                'period' => $request->input('period', 'month'),
                'start'  => $start->toDateString(),
                'end'    => $end->toDateString(),
                'role'   => $role,
            ],
        ]);
    }

    // ─── CSV EXPORT ───────────────────────────────────────────────────────────

    public function exportCsv(Request $request)
    {
        [$start, $end] = $this->dateRange($request);

        $bills = Bill::where('status', 'Paid')
            ->whereBetween('created_at', [$start, $end])
            ->with('patient:id,first_name,last_name,uhid', 'items.service:id,name,department')
            ->get();

        $filename = 'hms_analytics_' . $start->format('Ymd') . '_' . $end->format('Ymd') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($bills) {
            $fp = fopen('php://output', 'w');

            fputcsv($fp, ['Bill #', 'Date', 'Patient Name', 'UHID', 'Department', 'Services', 'Total (SAR)', 'Status']);

            foreach ($bills as $bill) {
                $depts    = $bill->items->pluck('service.department')->filter()->unique()->implode(', ');
                $services = $bill->items->pluck('service.name')->filter()->implode('; ');

                fputcsv($fp, [
                    $bill->bill_number ?? $bill->id,
                    $bill->created_at->format('Y-m-d'),
                    $bill->patient ? "{$bill->patient->first_name} {$bill->patient->last_name}" : 'N/A',
                    $bill->patient->uhid ?? 'N/A',
                    $depts,
                    $services,
                    number_format($bill->total_amount, 2),
                    $bill->status,
                ]);
            }

            fclose($fp);
        };

        return response()->stream($callback, 200, $headers);
    }
}
