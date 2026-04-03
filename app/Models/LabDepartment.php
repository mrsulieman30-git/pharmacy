<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabDepartment extends Model
{
    protected $fillable = ['name', 'description', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function tests()
    {
        return $this->hasMany(LabTest::class);
    }
}
