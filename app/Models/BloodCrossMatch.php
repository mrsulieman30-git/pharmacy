<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BloodCrossMatch extends Model
{
    use HasFactory;

    protected $guarded = [];

    // --- Relationships ---

    public function bag()
    {
        return $this->belongsTo(BloodBag::class, 'blood_bag_id');
    }

    public function transfusionRequest()
    {
        return $this->belongsTo(BloodTransfusionRequest::class, 'transfusion_request_id');
    }

    public function tester()
    {
        return $this->belongsTo(User::class, 'tested_by_user_id');
    }
}
