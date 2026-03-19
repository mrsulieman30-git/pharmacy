<?php

namespace Database\Seeders;

use App\Models\Clinic;
use Illuminate\Database\Seeder;

class ClinicSeeder extends Seeder
{
    public function run(): void
    {
        Clinic::create([
            'name' => 'General Medicine',
            'code' => 'GEN-01',
            'location' => 'Building A, Floor 1',
        ]);

        Clinic::create([
            'name' => 'Cardiology',
            'code' => 'CARD-01',
            'location' => 'Building A, Floor 2',
        ]);

        Clinic::create([
            'name' => 'Pediatrics',
            'code' => 'PED-01',
            'location' => 'Building B, Floor 1',
        ]);
    }
}
