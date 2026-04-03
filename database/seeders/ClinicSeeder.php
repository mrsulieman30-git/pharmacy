<?php

namespace Database\Seeders;

use App\Models\Clinic;
use Illuminate\Database\Seeder;

class ClinicSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $clinics = [
            ['name' => 'General Medicine', 'code' => 'GEN-MED', 'department' => 'Internal Medicine', 'location' => 'Main Building, Floor 1'],
            ['name' => 'Pediatrics', 'code' => 'PED-01', 'department' => 'Pediatrics', 'location' => 'Main Building, Floor 2'],
            ['name' => 'OB/GYN', 'code' => 'OBG-01', 'department' => 'Obstetrics & Gynecology', 'location' => 'East Wing, Floor 1'],
            ['name' => 'Cardiology', 'code' => 'CARD-01', 'department' => 'Cardiology', 'location' => 'East Wing, Floor 2'],
            ['name' => 'Dermatology', 'code' => 'DERM-01', 'department' => 'Dermatology', 'location' => 'West Wing, Floor 1'],
            ['name' => 'Orthopedics', 'code' => 'ORTH-01', 'department' => 'Orthopedics', 'location' => 'West Wing, Floor 2'],
            ['name' => 'Ophthalmology', 'code' => 'OPH-01', 'department' => 'Ophthalmology', 'location' => 'Specialty Center, Floor 1'],
            ['name' => 'ENT Clinic', 'code' => 'ENT-01', 'department' => 'Ear, Nose & Throat', 'location' => 'Specialty Center, Floor 2'],
            ['name' => 'Neurology', 'code' => 'NEUR-01', 'department' => 'Neurology', 'location' => 'Mental Health Center, Floor 1'],
            ['name' => 'Psychiatry', 'code' => 'PSY-01', 'department' => 'Psychiatry', 'location' => 'Mental Health Center, Floor 2'],
            ['name' => 'Urology', 'code' => 'UROL-01', 'department' => 'Urology', 'location' => 'Surgical Center, Floor 1'],
            ['name' => 'Gastroenterology', 'code' => 'GAST-01', 'department' => 'Gastroenterology', 'location' => 'Surgical Center, Floor 2'],
            ['name' => 'Dental Clinic', 'code' => 'DENT-01', 'department' => 'Dentistry', 'location' => 'Annex Building, Floor 1'],
            ['name' => 'Emergency Unit', 'code' => 'ER-01', 'department' => 'Emergency', 'location' => 'Ground Floor, North Gate'],
        ];

        foreach ($clinics as $clinic) {
            Clinic::updateOrCreate(['code' => $clinic['code']], $clinic);
        }
    }
}
