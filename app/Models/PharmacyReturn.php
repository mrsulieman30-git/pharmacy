<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacyReturn extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'restocked' => 'boolean',
    ];

    public function dispensation(): BelongsTo
    {
        return $this->belongsTo(PharmacyDispensation::class, 'dispensation_id');
    }

    public function returnedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by_user_id');
    }
}
