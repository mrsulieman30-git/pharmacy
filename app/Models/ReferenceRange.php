<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReferenceRange extends Model
{
    use HasFactory;

    protected $fillable = [
        'lab_test_id',
        'gender',       // 'Male', 'Female', 'All'
        'age_min',      // in Years
        'age_max',
        'range_low',
        'range_high',
        'critical_low',
        'critical_high',
    ];

    public function test()
    {
        return $this->belongsTo(LabTest::class, 'lab_test_id');
    }
}
