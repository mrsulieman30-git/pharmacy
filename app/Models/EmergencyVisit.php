<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EmergencyVisit extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'arrival_time' => 'datetime',
        'discharge_time' => 'datetime',
    ];

    // --- Relationships ---

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function registrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by_user_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_doctor_id');
    }

    // Synergy: Link to Billing
    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    // Synergy: Link to IPD
    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    // Accessor for Triage Color
    public function getTriageColorAttribute()
    {
        return match($this->triage_level) {
            '1' => 'bg-red-600 text-white',    // Resuscitation
            '2' => 'bg-orange-500 text-white', // Emergent
            '3' => 'bg-yellow-400 text-black', // Urgent
            '4' => 'bg-green-500 text-white',  // Less Urgent
            '5' => 'bg-blue-500 text-white',   // Non-Urgent
            default => 'bg-gray-200',
        };
    }
}
