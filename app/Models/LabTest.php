<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LabTest extends Model
{
    use HasFactory;

    protected $table = 'lab_tests';

    protected $fillable = [
        'service_id', // Added: Required for linking to Billing Service
        'lab_department_id',
        'name',
        'code',
        'description',
        'specimen_type',
        'tube_type',
        'tube_color',
        'alternative_tube_type',
        'alternative_tube_color',
        'units',
        'result_type',
        'result_config',
        'reference_ranges', // JSON Column for history/backup
        'is_panel',
        'is_pregnancy_test',
        'template_layout',
        'price',
    ];

    protected $casts = [
        'is_panel' => 'boolean',
        'is_pregnancy_test' => 'boolean',
        'result_config' => 'array',
        'reference_ranges' => 'array', // Added: Cast JSON column to array
    ];

    /**
     * Inventory Items associated with performing this test.
     */
    public function inventoryItems()
    {
        return $this->belongsToMany(LabInventoryItem::class)
                    ->withPivot(['quantity_used', 'unit_used'])
                    ->withTimestamps();
    }

    // --- Relationships ---

    /**
     * Link to the Billing Service entity.
     */
    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Link to the Optional Lab Department (e.g. Hematology, Microbiology).
     */
    public function department()
    {
        return $this->belongsTo(LabDepartment::class, 'lab_department_id');
    }

    /**
     * Ranges for this test (stored in child table).
     */
    public function referenceRanges()
    {
        return $this->hasMany(ReferenceRange::class);
    }

    /**
     * Components if this is a Panel (e.g. CBC -> RBC, WBC).
     */
    public function tests()
    {
        return $this->belongsToMany(LabTest::class, 'lab_test_panel', 'panel_id', 'test_id')
                    ->withTimestamps();
    }

    /**
     * Panels that contain this test.
     */
    public function panels()
    {
        return $this->belongsToMany(LabTest::class, 'lab_test_panel', 'test_id', 'panel_id');
    }

    /**
     * Predefined comments for results.
     */
    public function comments()
    {
        return $this->hasMany(LabComment::class);
    }
}
