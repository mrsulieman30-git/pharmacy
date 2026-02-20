<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Patient;
use Illuminate\Support\Facades\Hash;
use Faker\Factory as Faker;
use Carbon\Carbon;

class PatientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faker = Faker::create();
        
        // Common Medical Data Pools for Random Assignment
        $allergiesPool = ['Penicillin', 'Peanuts', 'Latex', 'Dust Mites', 'Shellfish', 'Sulfa Drugs', 'Aspirin', 'None'];
        $conditionsPool = ['Hypertension', 'Diabetes Type 2', 'Asthma', 'GERD', 'Arthritis', 'Migraine', 'Anemia', 'None'];
        $surgeriesPool = ['Appendectomy', 'C-Section', 'Tonsillectomy', 'Gallbladder Removal', 'None'];

        // Create 50 Patients
        for ($i = 1; $i <= 50; $i++) {
            
            // 1. Determine Age Group to ensure diversity
            $rand = rand(1, 100);
            if ($rand <= 10) {
                // Newborn (0-1 month)
                $dob = Carbon::now()->subDays(rand(0, 29));
            } elseif ($rand <= 20) {
                // Infant (1 month - 2 years)
                $dob = Carbon::now()->subMonths(rand(1, 24));
            } elseif ($rand <= 35) {
                // Child (2 - 12 years)
                $dob = Carbon::now()->subYears(rand(2, 12));
            } elseif ($rand <= 80) {
                // Adult (18 - 60)
                $dob = Carbon::now()->subYears(rand(18, 60));
            } else {
                // Elderly (60+)
                $dob = Carbon::now()->subYears(rand(60, 90));
            }

            // 2. Gender
            $gender = $faker->randomElement(['Male', 'Female']);
            
            // 3. Name
            $firstName = $gender === 'Male' ? $faker->firstNameMale : $faker->firstNameFemale;
            $lastName = $faker->lastName;

            // 4. Contact Info (Somalia Context +252)
            $countryCode = '+252';
            $localPhone = '90' . $faker->randomNumber(7, true); // E.g., 901234567
            $fullPhone = $countryCode . $localPhone;

            // 5. Generate UHID (Simple sequence for seeding: P-0001)
            $uhid = 'P-' . str_pad($i, 5, '0', STR_PAD_LEFT);

            // 6. Randomize Medical History
            // Allergies (Random 0 to 3 items)
            $patientAllergies = $faker->randomElements($allergiesPool, rand(0, 3));
            if (empty($patientAllergies)) $patientAllergies = []; // Ensure array

            // Chronic Conditions
            $history = $faker->randomElements($conditionsPool, rand(0, 2));
            // Remove 'None' if combined with others
            if (count($history) > 1 && in_array('None', $history)) {
                $history = array_diff($history, ['None']);
            }

            // 7. Address JSON Structure
            $address = [
                [
                    'type' => 'Home',
                    'street' => $faker->streetAddress,
                    'city' => 'Bosaso',
                    'state' => 'Bari',
                    'postal_code' => 'N/A',
                    'country' => 'Somalia'
                ]
            ];

            // Create Patient Record
            Patient::create([
                'uhid' => $uhid,
                'first_name' => $firstName,
                'middle_name' => $faker->firstNameMale, // Father's name usually
                'last_name' => $lastName,
                'gender' => $gender,
                'date_of_birth' => $dob,
                
                'primary_phone_country_code' => $countryCode,
                'primary_phone' => $fullPhone,
                'email' => $faker->unique()->safeEmail,
                'addresses' => $address,
                
                'patient_portal_password_hash' => Hash::make($localPhone), // Password is local phone as requested
                
                'allergies' => $patientAllergies,
                'past_medical_history' => $history,
                'surgical_history' => $faker->randomElements($surgeriesPool, rand(0, 1)),
                
                'blood_group' => $faker->randomElement(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']),
                'marital_status' => $dob->age > 18 ? $faker->randomElement(['Single', 'Married']) : 'Single',
                'nationality' => 'Somali',
                'occupation' => $dob->age > 18 ? $faker->jobTitle : 'Student',
                
                'created_by_user_id' => 1, // Assuming admin ID 1 exists
                'updated_by_user_id' => 1,
            ]);
        }
    }
}