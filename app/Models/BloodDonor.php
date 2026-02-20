<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class BloodDonor extends Model
{
    use HasFactory;

    protected $guarded = []; // Allow mass assignment for all

    protected $casts = [
        'medical_history' => 'array',
        'last_donation_date' => 'date',
    ];

    protected $appends = [
        'days_since_last_donation',
        'can_donate'
    ];

    // --- Accessors ---

    public function getDaysSinceLastDonationAttribute()
    {
        if (!$this->last_donation_date) return 999; // Never donated = infinite days
        return Carbon::parse($this->last_donation_date)->diffInDays(now());
    }

    public function getCanDonateAttribute()
    {
        // 1. Must be Active/Eligible
        if ($this->status !== 'Eligible') return false;

        // 2. Time gap rule (56 days / 2 months standard)
        return $this->days_since_last_donation >= 56;
    }

    // --- Relationships ---

    public function donations()
    {
        return $this->hasMany(BloodBag::class, 'donor_id');
    }

    /**
     * Link to the main Patient DB (for fetching Lab Results/History)
     */
    public function patient()
    {
        return $this->belongsTo(Patient::class, 'linked_patient_id');
    }
}
