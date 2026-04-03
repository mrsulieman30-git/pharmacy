<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\LabPartner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LabPartnerSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'labpartner@test.com'],
            [
                'name' => 'Al-Hayat Diagnostics',
                'password' => Hash::make('password'),
                'role' => 'external_lab',
                'speciality' => 'External Lab',
            ]
        );

        LabPartner::firstOrCreate(
            ['user_id' => $user->id],
            [
                'name' => 'Al-Hayat Diagnostics',
                'contact_person' => 'Dr. Ahmed Hassan',
                'phone' => '+252615001234',
                'email' => 'labpartner@test.com',
                'discount_percentage' => 25,
                'credit_limit' => 5000,
                'billing_cycle' => 'Monthly',
                'is_active' => true,
            ]
        );

        $this->command->info('Lab Partner seeded: labpartner@test.com / password');
    }
}
