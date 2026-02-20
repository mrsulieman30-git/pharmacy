<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NursingNote extends Model
{
    use HasFactory;

    protected $fillable = ['admission_id', 'nurse_id', 'note'];

    // --- ADD THIS METHOD ---
    public function user()
    {
        // Links the 'nurse_id' column to the 'users' table
        return $this->belongsTo(User::class, 'nurse_id');
    }

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }
}
