<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Service;

class BasicServiceSeeder extends Seeder
{
    public function run(): void
    {
        // 1. General Consultation
        Service::firstOrCreate(
            ['name' => 'Consultation'],
            [
                'code' => 'CONS-001',
                'price' => 50.00,
                'description' => 'General Physician Consultation Fee',
                'category' => 'Consultation',
                'is_active' => true,
                // FIX: Required field 'department' added
                'department' => 'OPD',
            ]
        );

        // 2. Example Lab Test
        Service::firstOrCreate(
            ['name' => 'Complete Blood Count (CBC)'],
            [
                'code' => 'LAB-CBC',
                'price' => 25.00,
                'description' => 'Standard blood panel',
                'category' => 'Lab',
                'is_active' => true,
                // FIX: Required fields added
                'department' => 'Laboratory',
                'specimen_type' => 'Whole Blood (EDTA)',
            ]
        );
    }
}
