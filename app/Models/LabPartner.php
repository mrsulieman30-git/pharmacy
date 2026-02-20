<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabPartner extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'contact_person',
        'phone',
        'email',
        'address',
        'discount_percentage',
        'credit_limit',
        'billing_cycle',
        'user_id',
        'is_active'
    ];

    protected $casts = [
        'discount_percentage' => 'float',
        'credit_limit' => 'float',
        'is_active' => 'boolean'
    ];

    protected $appends = ['current_due'];

    // Login User Account
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Bills generated for this lab
    public function bills()
    {
        return $this->hasMany(Bill::class);
    }

    // Orders sent by this lab
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    // Calculate how much they owe right now
    public function getCurrentDueAttribute()
    {
        // Sum of unpaid or partial bills
        // We calculate (Total - Paid) for all bills linked to this partner
        return $this->bills()
            ->whereIn('status', ['Unpaid', 'Partial'])
            ->get()
            ->sum(function ($bill) {
                return $bill->balance_due;
            });
    }
}
