<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicalNote extends Model
{
    use HasFactory;

    protected $fillable = [
        'appointment_id',
        'patient_id',
        'clinician_id', // Fixed: Added to allow saving
        'user_id',      // Fixed: Added to allow saving
        'template_id',
        'provisional_diagnosis',
        'data',         // Stores the dynamic fields as JSON
    ];

    protected $casts = [
        'data' => 'array',
    ];

    // --- Relationships ---

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function clinician()
    {
        return $this->belongsTo(User::class, 'clinician_id');
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function template()
    {
        return $this->belongsTo(Template::class);
    }
}
