<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'price',
        'cost',
        'description',
        'department',
        'category',
        'specimen_type',
        'units',
        'status',

        // --- Added for Pharmacy ---
        'formulary_status',        // e.g., Formulary, Non-Formulary
        'is_controlled_substance', // boolean
        'requires_prescription',
        'loyalty_points_eligible',
        'age_restriction',
        'billing_code',
        'medication_route',
        'drug_info',
        'image_path',
        'diseases_treated'
    ];

    protected $casts = [
        'is_controlled_substance' => 'boolean',
        'requires_prescription' => 'boolean',
        'loyalty_points_eligible' => 'boolean',
        'diseases_treated' => 'array',
        'price' => 'decimal:2',
        'cost' => 'decimal:2',
    ];

    // --- PHARMACY RELATIONSHIPS ---

    /**
     * Link to physical inventory batches in the Pharmacy.
     * Allows checking stock levels for this service.
     */
    public function inventoryItems()
    {
        return $this->hasMany(InventoryItem::class);
    }

    /**
     * Helper: Get total physical stock available across all batches.
     */
    public function getTotalStockAttribute()
    {
        return $this->inventoryItems()->sum('quantity_in_stock');
    }

    // --- LABORATORY RELATIONSHIPS ---

    /**
     * Link Service to LabTest Definition by Name.
     */
    public function labTest()
    {
        return $this->hasOne(LabTest::class, 'name', 'name');
    }

    /**
     * Helper to access reference ranges via the linked LabTest.
     */
    public function referenceRanges()
    {
        return $this->hasManyThrough(
            ReferenceRange::class,
            LabTest::class,
            'name',          // Foreign key on LabTest table...
            'lab_test_id',   // Foreign key on ReferenceRange table...
            'name',          // Local key on Service table...
            'id'             // Local key on LabTest table...
        );
    }
}
