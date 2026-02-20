<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicationDose extends Model
{
    protected $fillable = [
        'medication_administration_id',
        'scheduled_time',
        'status',
        'given_at',
        'given_by_user_id',
        'notes'
    ];

    protected $casts = [
        'scheduled_time' => 'datetime',
        'given_at' => 'datetime'
    ];

    /**
     * Relationship to the main prescription (MAR).
     * We must specify 'medication_administration_id' because the method name is 'parent'.
     */
    public function parent()
    {
        return $this->belongsTo(MedicationAdministration::class, 'medication_administration_id');
    }
}
