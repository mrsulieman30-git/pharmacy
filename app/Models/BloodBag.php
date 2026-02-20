<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class BloodBag extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'collected_at' => 'datetime',
        'expires_at' => 'datetime',
        'discharged_at' => 'datetime',
        'volume_ml' => 'decimal:2',
        'is_screened' => 'boolean',
        'is_safe' => 'boolean',
    ];

    protected $appends = [
        'days_remaining',
        'is_issuable' // Ready for patient use
    ];

    // --- Accessors ---

    public function getDaysRemainingAttribute()
    {
        if (!$this->expires_at) return 0;
        return (int) Carbon::now()->diffInDays($this->expires_at, false);
    }

    public function getIsIssuableAttribute()
    {
        // Must be Available + Screened + Safe + Not Expired
        return $this->status === 'Available' &&
               $this->is_screened &&
               $this->is_safe &&
               $this->days_remaining >= 0;
    }

    // --- Relationships ---

    public function donor()
    {
        return $this->belongsTo(BloodDonor::class);
    }

    /**
     * If reserved for a specific transfusion request
     */
    public function reservedFor()
    {
        return $this->belongsTo(Patient::class, 'reserved_for_patient_id');
    }

    public function crossMatches()
    {
        return $this->hasMany(BloodCrossMatch::class, 'blood_bag_id');
    }
}
