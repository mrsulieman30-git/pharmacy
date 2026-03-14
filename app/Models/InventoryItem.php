<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'expiry_date' => 'date',
        'unit_cost' => 'decimal:2',
        'quantity_in_stock' => 'integer',
        'reorder_level' => 'integer',
        'diseases_treated' => 'array',
    ];

    // --- Relationships ---

    /**
     * Link to the Master Service Catalog (The "Parent" definition)
     */
    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    // --- Accessors ---

    public function getIsExpiredAttribute()
    {
        return $this->expiry_date && $this->expiry_date->isPast();
    }

    public function getStockStatusAttribute()
    {
        if ($this->quantity_in_stock <= 0) return 'Out of Stock';
        if ($this->quantity_in_stock <= $this->reorder_level) return 'Low Stock';
        return 'In Stock';
    }
}
