<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'doctor_id',
        'appointment_id',
        'order_date',
        'status',    // Pending, Completed, Cancelled
        'priority',  // Routine, Urgent, Stat
        'notes'
    ];

    protected $casts = [
        'order_date' => 'datetime',
    ];

    /**
     * Get the patient who placed the order.
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * Get the doctor who created the order.
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    /**
     * Get the appointment associated with this order.
     */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /**
     * Get the items (Tests, Drugs) inside this order.
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Get the Bill associated with this order.
     * We link them via the Appointment ID since bills are usually generated per appointment.
     */
    public function bill(): HasOne
    {
        return $this->hasOne(Bill::class, 'appointment_id', 'appointment_id');
    }
}
