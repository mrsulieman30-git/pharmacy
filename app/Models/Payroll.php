<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'period_start',
        'period_end',
        'base_salary',
        'commission_amount',
        'shift_pay',
        'deductions',
        'bonus',
        'net_total',
        'shifts_worked',
        'revenue_generated',
        'status',
        'payment_date',
        'reference_no'
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'payment_date' => 'date',
        'base_salary' => 'float',
        'commission_amount' => 'float',
        'shift_pay' => 'float',
        'net_total' => 'float',
        'revenue_generated' => 'float'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
