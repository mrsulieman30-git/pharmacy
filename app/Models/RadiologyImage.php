<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class RadiologyImage extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'dicom_metadata' => 'array',
    ];

    protected $appends = ['url'];

    public function getUrlAttribute()
    {
        return Storage::url($this->file_path);
    }

    public function report()
    {
        return $this->belongsTo(RadiologyReport::class, 'radiology_report_id');
    }
}
