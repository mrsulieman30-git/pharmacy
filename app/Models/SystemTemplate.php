<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemTemplate extends Model
{
    protected $fillable = [
        'title',
        'content',
        'category',
        'department_id',
        'is_active',
        'shortcut'
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
