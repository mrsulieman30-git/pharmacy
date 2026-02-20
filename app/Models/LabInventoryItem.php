<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabInventoryItem extends Model
{
    use HasFactory;

    protected $table = 'lab_inventory_items';

    protected $fillable = [
        'name',
        'sku',
        'brand',            // New
        'batch_number',     // New
        'expiry_date',      // New
        'item_type',        // Reagent, Consumable, etc.
        'sub_category',     // Lab Department
        'description',
        'quantity_in_stock',
        'reorder_level',
        'unit',
        'unit_cost',
        'currency',         // New
        'supplier',
        'photo_url',        // New
    ];

    protected $casts = [
        'expiry_date' => 'date',
        'quantity_in_stock' => 'integer',
        'reorder_level' => 'integer',
        'unit_cost' => 'decimal:2',
    ];

    // Helper to check status
    public function getStatusAttribute()
    {
        if ($this->quantity_in_stock <= 0) return 'Out of Stock';
        if ($this->quantity_in_stock <= $this->reorder_level) return 'Low Stock';
        return 'In Stock';
    }

    // Relationship to transactions
    public function transactions()
    {
        return $this->hasMany(LabStockTransaction::class);
    }
}
