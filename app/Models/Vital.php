<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vital extends Model
{
    use HasFactory;

    protected $fillable = [
        // IDs
        'patient_id',
        'appointment_id',
        'entered_by_user_id', // Standardized for new logic
        'recorded_by_user_id', // Kept for backward compatibility

        // Metadata
        'source',             // e.g., 'Emergency', 'IPD', 'Triage'
        'recorded_at',

        // Clinical Data
        'bp_systolic',
        'bp_diastolic',
        'heart_rate',
        'respiratory_rate',
        'temperature',        // Controller sends 'temperature'
        'temperature_celsius',// DB column might be this
        'oxygen_saturation',
        'spo2',               // Alias for oxygen_saturation

        // Anthropometry
        'weight',
        'height',
        'weight_kg',
        'height_cm',

        // Other
        'pain_score',
        'notes',
    ];

    /**
     * Mutator to handle 'spo2' input and save it to 'oxygen_saturation' column
     * This fixes the mismatch between the Form (spo2) and Database (oxygen_saturation)
     */
    public function setSpo2Attribute($value)
    {
        $this->attributes['oxygen_saturation'] = $value;
    }

    /**
     * Mutator to handle 'temperature' input and save it to 'temperature_celsius' column
     */
    public function setTemperatureAttribute($value)
    {
        $this->attributes['temperature_celsius'] = $value;
    }

    // --- Relationships ---

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function user(): BelongsTo
    {
        // Tries 'entered_by' first (new logic), falls back to 'recorded_by' (old logic)
        return $this->belongsTo(User::class, 'entered_by_user_id')
            ->withDefault(function ($user, $vital) {
                return User::find($vital->recorded_by_user_id);
            });
    }

    // Alias for existing code that might use recorder()
    public function recorder(): BelongsTo
    {
        return $this->user();
    }
}
