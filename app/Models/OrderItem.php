<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'service_id',
        'status', // Pending, Sample Collected, Result Ready, Completed
        'price',
        'quantity',
        'dosage',
        'rejection_reason' // Added
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    // Singular (Legacy/Shortcut)
    public function labResult()
    {
        return $this->hasOne(LabResult::class)->latest();
    }

    // Plural (For Panels)
    public function labResults()
    {
        return $this->hasMany(LabResult::class);
    }

    // Link to Radiology/Operative notes if needed
    public function radiologyReport()
    {
        return $this->hasOne(RadiologyReport::class);
    }

    public function operativeNote()
    {
        return $this->hasOne(OperativeNote::class);
    }
}
