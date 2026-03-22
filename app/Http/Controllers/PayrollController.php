<?php
// File purpose: Manages Advanced HR Payroll, Overtime, and Omni-Channel Commission | Agent role: finance_domain_expert | Date: 2026-02-20 | Changelog: // changes: added omni-channel revenue tracking (Orders + Appointments), auto-calculated hourly/overtime rates, and enhanced reporting.

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Payroll;
use App\Models\Bill;
use App\Models\Expense;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Carbon\Carbon;

class PayrollController extends Controller
{
    /**
     * Main Payroll Dashboard
     */
    public function index()
    {
        // 1. Segment Employees
        $fullTimeEmployees = User::whereIn('employment_type', ['Full-time', 'Permanent'])
            ->whereIn('role', ['doctor', 'clinician', 'nurse', 'clerk', 'admin', 'lab', 'pharmacy', 'radiology'])
            ->orderBy('name')
            ->get();

        $contractors = User::whereIn('employment_type', ['Contractor', 'Part-time', 'Consultant'])
            ->orderBy('name')
            ->get();

        $recentPayrolls = Payroll::with('user')->latest()->paginate(10);

        // 2. Calculate Current Hospital Balance (Liquid Cash)
        $totalCollected = Bill::sum('paid_amount');
        $totalExpenses = Expense::sum('amount');
        $hospitalBalance = $totalCollected - $totalExpenses;

        return Inertia::render('Finance/Payroll/Index', [
            'fullTimeEmployees' => $fullTimeEmployees,
            'contractors' => $contractors,
            'recentPayrolls' => $recentPayrolls,
            'hospitalBalance' => $hospitalBalance
        ]);
    }

    /**
     * API: Advanced Omni-Channel Commission & Overtime Calculator
     */
    public function calculateCommission(Request $request, User $user)
    {
        $start = Carbon::parse($request->input('start_date'))->startOfDay();
        $end = Carbon::parse($request->input('end_date'))->endOfDay();

        // 1. Revenue from Outpatient Appointments
        $appointmentRevenue = Bill::whereHas('appointment', function($q) use ($user) {
                $q->where('clinician_id', $user->id);
            })
            ->where('status', 'Paid')
            ->whereBetween('updated_at', [$start, $end])
            ->sum('total_amount');

        // 2. Revenue from Clinical Orders (Labs, Prescriptions, Radiology, IPD)
        $orderRevenue = DB::table('orders')
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->where(function($query) use ($user) {
                $query->where('orders.doctor_id', $user->id)
                      ->orWhere('orders.clinician_id', $user->id);
            })
            ->where('order_items.status', '!=', 'Cancelled')
            ->whereBetween('orders.created_at', [$start, $end])
            ->sum('order_items.price');

        $generatedRevenue = $appointmentRevenue + $orderRevenue;

        // 3. Commission Math
        $commission = 0;
        if ($user->commission_percentage > 0) {
            $commission = $generatedRevenue * ($user->commission_percentage / 100);
        }

        // 4. Auto-Calculate Advanced Rates (Assuming standard 160 hr/month)
        $hourlyRate = $user->fixed_salary > 0 ? ($user->fixed_salary / 160) : 0;
        $overtimeRate = $hourlyRate * 1.5;

        // 5. Prevent Duplicate Base Salary Payments
        $salaryAlreadyPaid = false;
        if (in_array($user->compensation_type, ['Salary', 'Salary + Commission'])) {
            $salaryAlreadyPaid = Payroll::where('user_id', $user->id)
                ->whereMonth('period_end', Carbon::parse($request->input('end_date'))->month)
                ->whereYear('period_end', Carbon::parse($request->input('end_date'))->year)
                ->where('base_salary', '>', 0)
                ->exists();
        }

        return response()->json([
            'total_revenue' => round($generatedRevenue, 2),
            'appointment_revenue' => round($appointmentRevenue, 2),
            'order_revenue' => round($orderRevenue, 2),
            'commission_amount' => round($commission, 2),
            'base_salary' => (float) $user->fixed_salary,
            'shift_rate' => (float) $user->shift_rate,
            'hourly_rate' => round($hourlyRate, 2),
            'overtime_rate' => round($overtimeRate, 2),
            'salary_already_paid' => $salaryAlreadyPaid
        ]);
    }

    /**
     * Store a Payroll Record (Pay Run) and Auto-Record Financial Expense
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'period_start' => 'required|date',
            'period_end' => 'required|date',
            'base_salary' => 'required|numeric|min:0',
            'commission_amount' => 'required|numeric|min:0',
            'shifts_worked' => 'nullable|numeric|min:0', // Changed to numeric for partial shifts/hours
            'shift_pay' => 'nullable|numeric|min:0',
            'bonus' => 'nullable|numeric|min:0', // This can include Overtime pay
            'deductions' => 'nullable|numeric|min:0',
            'net_total' => 'required|numeric|min:0.01',
            'revenue_generated' => 'nullable|numeric'
        ]);

        $currentBalance = Bill::sum('paid_amount') - Expense::sum('amount');

        // 1. Hospital Financial Shield
        if ($validated['net_total'] > $currentBalance) {
            throw ValidationException::withMessages([
                'net_total' => "Insufficient Funds. Hospital Balance: " . number_format($currentBalance, 2) . " - Required: " . number_format($validated['net_total'], 2)
            ]);
        }

        // 2. Server-Side Duplicate Check
        $user = User::findOrFail($validated['user_id']);
        if ($validated['base_salary'] > 0) {
            $exists = Payroll::where('user_id', $user->id)
                ->whereMonth('period_end', Carbon::parse($validated['period_end'])->month)
                ->whereYear('period_end', Carbon::parse($validated['period_end'])->year)
                ->where('base_salary', '>', 0)
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'base_salary' => "Base salary for this month has already been paid to " . $user->name
                ]);
            }
        }

        DB::transaction(function () use ($validated, $user) {
            $currentUserId = Auth::id();

            // A. Create Payroll Record
            $payroll = Payroll::create([
                'user_id' => $validated['user_id'],
                'period_start' => $validated['period_start'],
                'period_end' => $validated['period_end'],
                'base_salary' => $validated['base_salary'],
                'commission_amount' => $validated['commission_amount'],
                'shifts_worked' => collect($validated['shifts_worked'] ?? 0)->map(fn($v) => (int)$v)->first(), // Convert safely to integer for DB schema
                'shift_pay' => $validated['shift_pay'] ?? 0,
                'bonus' => $validated['bonus'] ?? 0,
                'deductions' => $validated['deductions'] ?? 0,
                'net_total' => $validated['net_total'],
                'revenue_generated' => $validated['revenue_generated'] ?? 0,
                'status' => 'Paid',
                'payment_date' => now(),
                'reference_no' => 'PAY-' . strtoupper(uniqid()),
            ]);

            // B. Auto-Create Expense Record
            Expense::create([
                'category' => 'Salaries & Wages',
                'description' => "Payroll: {$user->name} ({$payroll->reference_no})",
                'amount' => $validated['net_total'],
                'expense_date' => now(),
                'recorded_by' => $currentUserId,
                'reference_no' => $payroll->reference_no
            ]);
        });

        return redirect()->back()->with('success', 'Payroll processed successfully and expense recorded.');
    }

    /**
     * Advanced Revenue Report: Combined Top Performers
     */
    public function report(Request $request)
    {
        $start = $request->input('start') ? Carbon::parse($request->input('start')) : Carbon::now()->startOfMonth();
        $end = $request->input('end') ? Carbon::parse($request->input('end')) : Carbon::now()->endOfMonth();

        // Dynamically fetch and merge revenue for all clinical staff
        $clinicians = User::whereIn('role', ['doctor', 'clinician', 'nurse', 'lab', 'pharmacy'])->get();
        $reportData = collect();

        foreach ($clinicians as $clinician) {
            $appointmentRev = Bill::whereHas('appointment', fn($q) => $q->where('clinician_id', $clinician->id))
                ->where('status', 'Paid')
                ->whereBetween('updated_at', [$start, $end])
                ->sum('total_amount');

            $orderRev = DB::table('orders')
                ->join('order_items', 'orders.id', '=', 'order_items.order_id')
                ->where(fn($q) => $q->where('orders.doctor_id', $clinician->id)->orWhere('orders.clinician_id', $clinician->id))
                ->where('order_items.status', '!=', 'Cancelled')
                ->whereBetween('orders.created_at', [$start, $end])
                ->sum('order_items.price');

            $totalRev = $appointmentRev + $orderRev;

            if ($totalRev > 0 || $clinician->fixed_salary > 0) {
                $reportData->push([
                    'id' => $clinician->id,
                    'name' => $clinician->name,
                    'role' => ucfirst($clinician->role),
                    'employment_type' => $clinician->employment_type,
                    'commission_percentage' => (float) $clinician->commission_percentage,
                    'appointment_revenue' => (float) $appointmentRev,
                    'order_revenue' => (float) $orderRev,
                    'revenue_generated' => (float) $totalRev,
                    'projected_commission' => (float) ($totalRev * ($clinician->commission_percentage / 100)),
                    'fixed_salary' => (float) $clinician->fixed_salary
                ]);
            }
        }

        // Sort by highest revenue generator
        $report = $reportData->sortByDesc('revenue_generated')->values();

        return Inertia::render('Finance/Payroll/Report', [
            'report' => $report,
            'filters' => ['start' => $start->toDateString(), 'end' => $end->toDateString()]
        ]);
    }
}
