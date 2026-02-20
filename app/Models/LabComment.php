<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabComment extends Model
{
    use HasFactory;

    protected $fillable = [
        'shortcut',
        'content',
        'department',
        'lab_test_id'
    ];

    public function test()
    {
        return $this->belongsTo(LabTest::class, 'lab_test_id');
    }
}
