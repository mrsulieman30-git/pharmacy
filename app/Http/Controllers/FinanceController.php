<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Expense;
use App\Models\BillItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Carbon\Carbon;

class FinanceController extends Controller
{
    public function index(Request $request)
    {
        $start = $request->input('start') ? Carbon::parse($request->input('start')) : Carbon::now()->startOfMonth();
        $end = $request->input('end') ? Carbon::parse($request->input('end')) : Carbon::now()->endOfMonth();

        // 1. Revenue & Income (Net)
        // Revenue = Total Billed - Discounts Given - Insurance Adjustments (if any, handled in total)
        // Actually, Insurance Amount is revenue too (just from a different source).
        // So Revenue = Total Amount - Discount Amount.
        $totalRevenue = Bill::whereBetween('created_at', [$start, $end])
            ->sum(DB::raw('total_amount - discount_amount'));

        $collectedRevenue = Bill::whereBetween('created_at', [$start, $end])->sum('paid_amount');

        // Receivables = (Total - Discount) - Paid
        $receivables = Bill::whereBetween('created_at', [$start, $end])
            ->sum(DB::raw('(total_amount - discount_amount) - paid_amount'));

        // Insurance Pending (Only insurance portion)
        $insurancePending = Bill::whereBetween('created_at', [$start, $end])
            ->where('insurance_amount', '>', 0)
            ->where('status', '!=', 'Paid')
            ->sum('insurance_amount');

        // Total Uncollected
        $uncollectedAmount = Bill::where('status', 'Unpaid')
            ->whereBetween('created_at', [$start, $end])
            ->sum(DB::raw('(total_amount - discount_amount) - paid_amount'));

        // 2. Expenses
        $totalExpenses = Expense::whereBetween('expense_date', [$start, $end])->sum('amount');

        // Cost of Services (COGS)
        $serviceCosts = BillItem::whereHas('bill', function($q) use ($start, $end) {
                $q->whereBetween('created_at', [$start, $end]);
            })
            ->join('services', 'bill_items.service_id', '=', 'services.id')
            ->sum(DB::raw('bill_items.quantity * services.cost'));

        // 3. Profitability
        $grossProfit = $totalRevenue - $serviceCosts;
        $netProfit = $totalRevenue - $totalExpenses;

        // 4. Charts Data
        $dailyRevenue = Bill::selectRaw('DATE(created_at) as date, SUM(total_amount - discount_amount) as total')
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('date')
            ->get();

        $deptRevenue = BillItem::whereHas('bill', function($q) use ($start, $end) {
                $q->whereBetween('created_at', [$start, $end]);
            })
            ->join('services', 'bill_items.service_id', '=', 'services.id')
            ->select('services.department', DB::raw('SUM(bill_items.total_price) as total'))
            ->groupBy('services.department')
            ->get();

        $methodRevenue = DB::table('payments')
            ->whereBetween('created_at', [$start, $end])
            ->select('method', DB::raw('SUM(amount) as total'))
            ->groupBy('method')
            ->get();

        return Inertia::render('Finance/Index', [
            'stats' => [
                'revenue' => $totalRevenue,
                'collected' => $collectedRevenue,
                'uncollected' => $uncollectedAmount,
                'receivables' => $receivables,
                'insurance_pending' => $insurancePending,
                'expenses' => $totalExpenses,
                'net_profit' => $netProfit
            ],
            'charts' => [
                'daily' => $dailyRevenue,
                'departments' => $deptRevenue,
                'methods' => $methodRevenue
            ],
            'filters' => [
                'start' => $start->toDateString(),
                'end' => $end->toDateString()
            ]
        ]);
    }
}
