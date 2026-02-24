<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RadiologyReport extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'sections' => 'array',
    ];

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_user_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(RadiologyTemplate::class, 'radiology_template_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(RadiologyImage::class);
    }
}
