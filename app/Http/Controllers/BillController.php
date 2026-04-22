<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Service;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class BillController extends Controller
{
    /**
     * Display a listing of bills.
     * Supports filtering by Patient Name, UHID, or Lab Partner Name.
     */
    public function index(Request $request): Response
    {
        // Exclude Pharmacy bills from main billing dashboard
        $query = Bill::with(['patient', 'labPartner'])
            ->where('department', '!=', 'Pharmacy');

        if ($request->has('search')) {
            $term = $request->search;
            $query->where(function($q) use ($term) {
                $q->where('id', 'like', "%$term%")
                  ->orWhereHas('patient', function($p) use ($term) {
                      $p->where('first_name', 'like', "%$term%")
                        ->orWhere('last_name', 'like', "%$term%")
                        ->orWhere('uhid', 'like', "%$term%");
                  })
                  ->orWhereHas('labPartner', function($l) use ($term) {
                      $l->where('name', 'like', "%$term%");
                  });
            });
        }

        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        return Inertia::render('Billing/Index', [
            'bills' => $query->latest()->paginate(10)->withQueryString(),
        ]);
    }

    /**
     * Display the specified bill details.
     */
    public function show(Bill $bill): Response
    {
        $bill->load(['patient', 'items.service', 'insuranceProvider', 'labPartner']);
        return Inertia::render('Billing/Show', ['bill' => $bill]);
    }

    /**
     * Generate or Update a Bill based on an Appointment context.
     * Handles Consultation Fee Override per Doctor.
     */
    public function store(Request $request, Appointment $appointment)
    {
        $appointment->load(['orders.items.service', 'clinician']);

        DB::transaction(function () use ($appointment) {
            // 1. Create or Retrieve Bill
            $bill = Bill::firstOrCreate(
                ['appointment_id' => $appointment->id],
                [
                    'patient_id' => $appointment->patient_id,
                    'status'     => 'Unpaid',
                    'created_by_user_id' => Auth::id()
                ]
            );

            // 2. Add Consultation Fee
            $consultationService = Service::where('name', 'Consultation')->first();

            if ($consultationService) {
                // Only add if not already present
                if (!$bill->items()->where('service_id', $consultationService->id)->exists()) {

                    // Add service using model helper (handles defaults)
                    $item = $bill->addService($consultationService, 1);

                    // Check for Doctor Specific Fee Override
                    $docFee = $appointment->clinician->consultation_fee ?? null;

                    if ($item && $docFee !== null && $docFee > 0) {
                        // Update price to match doctor's rate
                        // Note: This assumes self-pay for the difference, or recalculates based on insurance rules.
                        // For simplicity, we update the unit price and assume standard co-pay calculation logic applies.
                        $item->update([
                            'unit_price' => $docFee,
                            'total_price' => $docFee,
                            // Reset co-pay/insurance split based on new total if needed,
                            // but usually consultation is fixed. Here we set patient pay to fee if no insurance.
                            'patient_co_pay' => $bill->insurance_provider_id ? $item->patient_co_pay : $docFee
                        ]);

                        // Trigger total recalculation
                        $bill->recalculateTotals();
                    }
                }
            }

            // 3. Add Ordered Services (CPOE)
            if ($appointment->orders) {
                foreach ($appointment->orders as $order) {
                    foreach ($order->items as $item) {
                        if ($item->service && $item->service->department !== 'Pharmacy') {
                            // Avoid duplicates in bill
                            if (!$bill->items()->where('service_id', $item->service->id)->exists()) {
                                $bill->addService($item->service, 1);
                            }
                        }
                    }
                }
            }
        });

        return redirect()->route('billing.show', $appointment->bill->id ?? 0)
            ->with('success', 'Bill generated successfully.');
    }

    /**
     * Record a payment against the bill.
     * Triggers unlocking of Lab/Pharmacy orders if paid.
     */
    public function recordPayment(Request $request, Bill $bill)
    {
        $validated = $request->validate([
            'paid_amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string'
        ]);
        
        DB::transaction(function () use ($bill, $validated) {
            $bill->paid_amount += $validated['paid_amount'];
            $bill->save();
            
            // 1. Record the Payment in the payments table for reporting
            \App\Models\Payment::create([
                'bill_id' => $bill->id,
                'amount' => $validated['paid_amount'],
                'method' => $validated['payment_method'],
                'department' => $bill->department ?? 'General',
                'recorded_by' => Auth::id(),
                'transaction_ref' => 'BILL-' . strtoupper(uniqid())
            ]);

            // 2. Recalculate status
            $bill->recalculateTotals();

            // UNLOCK ORDERS: If status is Paid or Partial, release to departments
            if ($bill->status === 'Paid' || $bill->status === 'Partial') {
                $this->unlockOrders($bill);
            }
        });

        return back()->with('success', 'Payment recorded and tracked. Services unlocked if applicable.');
    }

    /**
     * Helper: Move orders from 'Pending Payment' to 'Pending'.
     * This makes them visible to Lab/Pharmacy dashboards.
     */
    private function unlockOrders(Bill $bill)
    {
        if ($bill->appointment_id) {
            // Find order items linked to this appointment
            // Updates status from 'Pending Payment' -> 'Pending'
            OrderItem::whereHas('order', function($q) use ($bill) {
                    $q->where('appointment_id', $bill->appointment_id);
                })
                ->where('status', 'Pending Payment')
                ->update(['status' => 'Pending']);
        }
    }

    /**
     * Apply a global discount to the bill.
     */
    public function applyDiscount(Request $request, Bill $bill)
    {
        $validated = $request->validate([
            'discount_amount' => 'required|numeric|min:0',
            'discount_reason' => 'required|string|max:255',
        ]);

        $bill->update($validated);
        $bill->recalculateTotals();

        return back()->with('success', 'Discount applied.');
    }

    /**
     * Void a bill (Soft Delete).
     */
    public function destroy(Bill $bill)
    {
        // Allow admin to void paid bills
        if ($bill->status === 'Paid' && Auth::user()->role !== 'admin' && Auth::user()->role !== 'Super Admin') {
            return back()->with('error', 'Only Admins can void a fully paid bill.');
        }

        DB::transaction(function () use ($bill) {
            // Delete payments associated with this bill (Undo finance)
            $bill->payments()->delete();

            // Mark items back to Pending or handle logic if needed
            // Currently items are linked via service_id. OrderItems status might need to be reversed if tightly coupled.

            $bill->update(['status' => 'Void', 'paid_amount' => 0]);
            $bill->delete(); // Soft delete
        });

        return redirect()->route('billing.index')->with('success', 'Bill voided and payments undone.');
    }

    /**
     * Bulk Pay multiple bills (e.g., Admin settling multiple accounts).
     */
    public function bulkPay(Request $request) {
        $request->validate(['ids' => 'required|array']);

        DB::transaction(function () use ($request) {
            $bills = Bill::whereIn('id', $request->ids)->where('status', '!=', 'Paid')->get();
            foreach($bills as $bill) {
                // Pay remaining balance
                $bill->paid_amount += $bill->balance_due;
                $bill->recalculateTotals();

                // Unlock services
                $this->unlockOrders($bill);
            }
        });

        return back()->with('success', 'Selected bills marked as paid and services unlocked.');
    }

    /**
     * Print the Invoice (PDF/HTML View).
     */
    public function printInvoice(Bill $bill)
    {
        $bill->load(['patient', 'items.service', 'insuranceProvider', 'creator', 'labPartner']);

        return view('reports.bill_invoice', [
            'bill' => $bill,
            'title' => 'Invoice #' . str_pad($bill->id, 6, '0', STR_PAD_LEFT),
            'patient' => $bill->patient
        ]);
    }
}
