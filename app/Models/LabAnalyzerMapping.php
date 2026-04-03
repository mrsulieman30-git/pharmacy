<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabAnalyzerMapping extends Model
{
    use HasFactory;

    protected $fillable = [
        'analyzer_id',
        'analyzer_code',
        'lab_test_id',
        'notes'
    ];

    public function test()
    {
        return $this->belongsTo(LabTest::class, 'lab_test_id');
    }
}
