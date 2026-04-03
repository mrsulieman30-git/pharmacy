<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Bed extends Model
{
    use HasFactory;

    protected $fillable = [
        'bed_number',
        'ward_id',
        'room_number',
        'status',
    ];

    protected $appends = ['ward'];

    public function getWardAttribute()
    {
        return $this->wardRelation ? $this->wardRelation->name : 'Unknown';
    }

    public function wardRelation()
    {
        return $this->belongsTo(Ward::class, 'ward_id');
    }

    /**
     * Get the current admission for the bed.
     */
    public function currentAdmission(): HasOne
    {
        return $this->hasOne(Admission::class)->where('status', 'Admitted');
    }
}
