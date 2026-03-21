<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacyDispensation extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_item_id',
        'inventory_item_id',   // FIX: Changed from inventory_id
        'quantity_dispensed',
        'dispensed_by_user_id',
        'verified_by_user_id',
        'verified_at',
        'batch_number_dispensed',
        'expiry_date_dispensed',
        'adc_machine_id',
        'dispense_location',
        'dispense_type',
        'pharmacist_notes',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
        'expiry_date_dispensed' => 'date',
    ];

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    // FIX: Relate to InventoryItem class
    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function dispenser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispensed_by_user_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }
}
