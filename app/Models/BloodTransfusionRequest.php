<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BloodTransfusionRequest extends Model
{
    use HasFactory;

    protected $guarded = [];

    // --- Relationships ---

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    /**
     * The lab work done for this request (Compatibility Testing)
     */
    public function crossMatches()
    {
        return $this->hasMany(BloodCrossMatch::class, 'transfusion_request_id');
    }
}
