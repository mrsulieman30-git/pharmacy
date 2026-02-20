<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Template extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',      // e.g., 'Consultation', 'Surgery', 'Discharge'
        'fields',    // JSON structure defining the form fields
        'is_active',
    ];

    protected $casts = [
        'fields' => 'array', // Automatically convert JSON to PHP Array
        'is_active' => 'boolean',
    ];

    /**
     * Relationships can be added here if needed.
     * For example, linking templates to specific departments or users.
     */
    public function clinicalNotes()
    {
        return $this->hasMany(ClinicalNote::class);
    }
}