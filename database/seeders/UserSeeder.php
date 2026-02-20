<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create or Update the Admin User
        User::updateOrCreate(
            ['email' => 'meg@alab.com'], // Search by email
            [
                'name' => 'Meg Admin',
                'password' => Hash::make('11111111'), // Correctly hashed password
                'role' => 'admin',
                'employment_type' => 'Full-time',
                'compensation_type' => 'Salary',
                'fixed_salary' => 5000.00,
                'salary_due_day' => 1,
            ]
        );

        // Create a Clinician for testing
        User::updateOrCreate(
            ['email' => 'doctor@alab.com'],
            [
                'name' => 'Dr. House',
                'password' => Hash::make('11111111'),
                'role' => 'doctor',
                'speciality' => 'Diagnostic Medicine',
                'employment_type' => 'Contractor',
                'compensation_type' => 'Salary + Commission',
                'fixed_salary' => 2000.00,
                'commission_percentage' => 15.00,
                'salary_due_day' => 5,
            ]
        );

        // Create a Lab Tech
        User::updateOrCreate(
            ['email' => 'lab@alab.com'],
            [
                'name' => 'Lab Technician',
                'password' => Hash::make('11111111'),
                'role' => 'lab',
                'employment_type' => 'Full-time',
                'compensation_type' => 'Salary',
                'fixed_salary' => 1500.00,
            ]
        );
    }
}
