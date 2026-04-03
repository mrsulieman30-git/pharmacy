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

    // --- Relationships ---

    /** Login User Account */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Bills generated for this lab */
    public function bills()
    {
        return $this->hasMany(Bill::class);
    }

    /** Orders sent by this lab */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    // --- Scopes ---

    /** Only active partners */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // --- Accessors ---

    /**
     * Calculate current outstanding balance using a single aggregate query
     * instead of loading all bills into memory (N+1 fix).
     */
    public function getCurrentDueAttribute()
    {
        return (float) $this->bills()
            ->whereIn('status', ['Unpaid', 'Partial'])
            ->selectRaw('COALESCE(SUM(total_amount - insurance_amount - discount_amount - paid_amount), 0) as due')
            ->value('due');
    }
}
