<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class Bill extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'patient_id',
        'appointment_id',
        'insurance_provider_id',
        'lab_partner_id',
        'lab_order_id',
        'total_amount',
        'insurance_amount',
        'patient_co_pay',
        'discount_amount',
        'discount_reason',
        'paid_amount',
        'status',
        'created_by_user_id',
        'guest_name' // Added to support walk-in customers
    ];

    protected $attributes = [
        'total_amount'     => 0.00,
        'insurance_amount' => 0.00,
        'patient_co_pay'   => 0.00,
        'discount_amount'  => 0.00,
        'paid_amount'      => 0.00,
        'status'           => 'Unpaid',
    ];

    protected $casts = [
        'total_amount'     => 'float',
        'insurance_amount' => 'float',
        'patient_co_pay'   => 'float',
        'discount_amount'  => 'float',
        'paid_amount'      => 'float',
    ];

    // Added customer_name to appends so it is available in JSON responses
    protected $appends = ['balance_due', 'customer_name'];

    // --- Relationships ---

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function insuranceProvider()
    {
        return $this->belongsTo(InsuranceProvider::class);
    }

    public function labPartner()
    {
        return $this->belongsTo(LabPartner::class);
    }

    /** Direct link to LabOrder (Fix #6: replaces time-window hack) */
    public function labOrder()
    {
        return $this->belongsTo(LabOrder::class);
    }

    public function items()
    {
        return $this->hasMany(BillItem::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function billableEvents()
    {
        return $this->hasMany(BillableEvent::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * Get the payments associated with the bill.
     */
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    // --- Accessors ---

    public function getBalanceDueAttribute()
    {
        // Logic: (Total Bill) - (Insurance Coverage) - (Discounts) - (Already Paid)
        $netPayable = $this->total_amount - $this->insurance_amount - $this->discount_amount;
        $balance = $netPayable - $this->paid_amount;

        return max(0, round($balance, 2));
    }

    /**
     * Get the display name for the customer (Patient Name or Guest Name).
     */
    public function getCustomerNameAttribute()
    {
        return $this->patient ? ($this->patient->first_name . ' ' . $this->patient->last_name) : ($this->guest_name ?? 'Guest/Walk-in');
    }

    // --- Core Business Logic ---

    /**
     * Add a service to the bill and automatically calculate insurance coverage or partner discounts.
     * @param \App\Models\Service $service
     * @param int $quantity
     * @return \App\Models\BillItem|null
     */
    public function addService($service, $quantity = 1)
    {
        if (!$service || !$service->id) return null;

        $unitPrice = (float) $service->price;
        $totalPrice = $unitPrice * $quantity;

        // Default Scenario: Patient pays everything (Self-Pay)
        $insuranceAmt = 0.00;
        $patientAmt = $totalPrice;
        $providerId = null;
        $autoDiscount = 0.00;

        // 1. Priority: Lab Partner (B2B)
        // If this bill belongs to an external lab, apply their discount percentage instead of insurance
        if ($this->lab_partner_id) {
            if (!$this->relationLoaded('labPartner')) $this->load('labPartner');

            if ($this->labPartner && $this->labPartner->discount_percentage > 0) {
                // Calculate discount amount based on partner agreement
                $autoDiscount = $totalPrice * ($this->labPartner->discount_percentage / 100);
                // Remaining amount is technically "Patient Pay" (which the Lab Partner pays later)
                // We handle this by applying the discount to the bill globally later
            }
        }
        // 2. Priority: Insurance (B2C)
        // Only check insurance if NOT a Lab Partner bill
        elseif ($this->patient_id) {
            // Find active primary policy covering today
            $policy = InsurancePolicy::where('patient_id', $this->patient_id)
                ->where('is_primary', true)
                ->whereDate('start_date', '<=', Carbon::now())
                ->whereDate('end_date', '>=', Carbon::now())
                ->first();

            if ($policy) {
                $providerId = $policy->insurance_provider_id;

                // Check if the provider has a specific contract for this service
                $contract = InsuranceContract::where('insurance_provider_id', $providerId)
                    ->where('service_id', $service->id)
                    ->first();

                if ($contract) {
                    // Calculate Splits based on Contract Rules
                    // If a specific co-pay amount is set AND is > 0, use it. Otherwise, fallback to coverage percentage.
                    // (A co_pay of exactly 0 is often just a default and shouldn't override a valid coverage percentage)
                    if ($contract->co_pay_amount !== null && $contract->co_pay_amount > 0) {
                        // Fixed Co-pay: Patient pays fixed amount, Insurance pays rest
                        $patientAmt = min($totalPrice, $contract->co_pay_amount * $quantity);
                        $insuranceAmt = max(0, $totalPrice - $patientAmt);
                    } elseif ($contract->coverage_percentage !== null) {
                        // Percentage: Insurance pays X%, Patient pays rest
                        // Note: Some percentages might be 0 meaning 0 coverage, handled here.
                        $insuranceAmt = $totalPrice * ($contract->coverage_percentage / 100);
                        $patientAmt = max(0, $totalPrice - $insuranceAmt);
                    }
                }
            }
        }

        // Wrap item creation and total recalculation in a transaction
        return DB::transaction(function () use ($service, $quantity, $unitPrice, $totalPrice, $insuranceAmt, $patientAmt, $providerId, $autoDiscount) {

            // Update Bill Header with Insurance Provider if detected (and not already set)
            if ($providerId && !$this->insurance_provider_id) {
                $this->update(['insurance_provider_id' => $providerId]);
            }

            // If lab partner discount applies, update global discount
            if ($autoDiscount > 0) {
                $this->discount_amount += $autoDiscount;
                if (!$this->discount_reason) $this->discount_reason = "Lab Partner Contract";
                $this->save();
            }

            // Create the Line Item
            $item = $this->items()->create([
                'service_id'       => $service->id,
                'quantity'         => $quantity,
                'unit_price'       => $unitPrice,
                'total_price'      => $totalPrice,
                'insurance_amount' => round($insuranceAmt, 2),
                'patient_co_pay'   => round($patientAmt, 2),
            ]);

            // Update Header Totals immediately
            $this->recalculateTotals();

            // Auto-mark $0 invoices as Paid
            if ($this->total_amount <= 0 && $this->status !== 'Paid') {
                $this->update(['status' => 'Paid']);
                $this->refreshTotal(); // Triggers the Paid event hooks
            }

            return $item;
        });
    }

    /**
     * Recalculate Bill Header Totals based on line items.
     * Iterates through all items to sum up totals and update payment status.
     */
    public function recalculateTotals()
    {
        // Reload items relationship to ensure fresh data
        $this->load('items');

        $this->total_amount = round($this->items->sum('total_price'), 2);
        $this->insurance_amount = round($this->items->sum('insurance_amount'), 2);

        // Base Patient Liability = Total - Insurance
        $baseCoPay = $this->total_amount - $this->insurance_amount;

        // Final Patient Liability = Base - Discount
        $this->patient_co_pay = max(0, $baseCoPay - $this->discount_amount);

        // Determine Payment Status
        if ($this->status !== 'Void') {
            // Floating point comparison safety
            if ($this->balance_due <= 0.01 && $this->total_amount > 0) {
                $this->status = 'Paid';
            } elseif ($this->paid_amount > 0) {
                $this->status = 'Partial';
            } else {
                $this->status = 'Unpaid';
            }
        }

        $this->save();
    }

    /**
     * NEW: Alias for recalculateTotals to fix Controller compatibility.
     * This method was missing and caused the error.
     */
    public function refreshTotal()
    {
        $this->recalculateTotals();
    }
}
