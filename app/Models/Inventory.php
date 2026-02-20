<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Inventory extends Model
{
    use HasFactory;

    protected $table = 'inventory';

    protected $fillable = [
        'name',
        'sku',
        'brand',
        'description',
        'category',      // Pharmacy, Laboratory, General
        'sub_category',  // Hematology, Microbiology, etc.
        'location',
        'quantity',
        'unit',
        'unit_cost',
        'currency',
        'supplier',
        'reorder_level',
        'image_path',
    ];

    protected $appends = ['photo_url'];

    public function getPhotoUrlAttribute()
    {
        return $this->image_path
            ? asset('storage/' . $this->image_path)
            : null;
    }
}
