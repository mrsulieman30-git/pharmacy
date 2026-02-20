<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'order_id', // Links to the main hospital order (financial)
        'lab_ref',  // Accession Number
        'status'
    ];

    /**
     * Generate a unique Accession Number for the day.
     * Format: LAB-YYYYMMDD-XXX
     */
    public static function generateLabRef()
    {
        $prefix = 'LAB-' . date('Ymd') . '-';

        $lastOrder = self::where('lab_ref', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        if (!$lastOrder) {
            return $prefix . '001';
        }

        // Extract last 3 digits
        $lastSequence = (int) substr($lastOrder->lab_ref, -3);
        $newSequence = str_pad($lastSequence + 1, 3, '0', STR_PAD_LEFT);

        return $prefix . $newSequence;
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function results()
    {
        return $this->hasMany(LabResult::class);
    }
}
