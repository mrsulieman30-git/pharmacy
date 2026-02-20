<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ClinicalNote;
use App\Models\Patient;
use App\Models\User;
use App\Models\Appointment;
use App\Models\Template;
use Faker\Factory as Faker;
use Carbon\Carbon;

class ClinicalNoteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faker = Faker::create();

        // 1. Ensure we have a Clinical Template (SOAP Note)
        // We need the IDs of these fields to structure the JSON data correctly
        $template = Template::firstOrCreate(
            ['name' => 'General Consultation (SOAP)'],
            [
                'type' => 'Consultation',
                'is_active' => true,
                'fields' => [
                    [
                        'id' => 'chief_complaint',
                        'type' => 'textarea',
                        'label' => 'Chief Complaint',
                        'required' => true,
                        'options' => []
                    ],
                    [
                        'id' => 'history_present_illness',
                        'type' => 'textarea',
                        'label' => 'History of Present Illness',
                        'required' => true,
                        'options' => []
                    ],
                    [
                        'id' => 'examination',
                        'type' => 'textarea',
                        'label' => 'Physical Examination',
                        'required' => true,
                        'options' => []
                    ],
                    [
                        'id' => 'plan',
                        'type' => 'textarea',
                        'label' => 'Treatment Plan',
                        'required' => true,
                        'options' => []
                    ],
                    [
                        'id' => 'follow_up',
                        'type' => 'dropdown',
                        'label' => 'Follow Up',
                        'required' => false,
                        'options' => ['1 Week', '2 Weeks', '1 Month', 'PRN (As Needed)']
                    ]
                ]
            ]
        );

        // Get Patients and Clinicians
        $patients = Patient::all();
        $clinicians = User::where('role', 'doctor')->orWhere('role', 'clinician')->get();

        if ($patients->isEmpty() || $clinicians->isEmpty()) {
            $this->command->warn("Skipping Clinical Notes: No patients or clinicians found. Run PatientSeeder and UserSeeder first.");
            return;
        }

        // 2. Create 50 Clinical Notes
        for ($i = 0; $i < 50; $i++) {
            $patient = $patients->random();
            $clinician = $clinicians->random();
            
            // Create a past appointment for this note
            $apptDate = Carbon::now()->subDays(rand(1, 365))->setTime(rand(8, 16), rand(0, 59));

            $appointment = Appointment::create([
                'patient_id' => $patient->id,
                'clinician_id' => $clinician->id,
                'appointment_time' => $apptDate,
                'duration_minutes' => 15,
                'status' => 'Completed', // Completed because it has a note
                'reason_for_visit' => $faker->sentence(3),
                'created_by_user_id' => 1, // Admin
                'created_at' => $apptDate,
                'updated_at' => $apptDate,
            ]);

            // Generate Diagnosis
            $diagnosisPool = [
                'Upper Respiratory Infection', 'Hypertension', 'Type 2 Diabetes', 'Acute Gastritis', 
                'Migraine Headache', 'Lower Back Pain', 'Bronchitis', 'Otitis Media', 
                'Urinary Tract Infection', 'Allergic Rhinitis', 'Gastroenteritis'
            ];
            $diagnosis = $faker->randomElement($diagnosisPool);

            // Generate Field Data matching the Template IDs
            $noteData = [
                [
                    'template_field_id' => 'chief_complaint',
                    'value' => $faker->sentence(6)
                ],
                [
                    'template_field_id' => 'history_present_illness',
                    'value' => $faker->paragraph(2)
                ],
                [
                    'template_field_id' => 'examination',
                    'value' => "BP: 120/80, HR: 72, Temp: 36.5C. Chest clear. Abdomen soft, non-tender."
                ],
                [
                    'template_field_id' => 'plan',
                    'value' => "1. Rest and hydration.\n2. Paracetamol 1g TDS PRN.\n3. Review if symptoms persist."
                ],
                [
                    'template_field_id' => 'follow_up',
                    'value' => $faker->randomElement(['1 Week', 'PRN (As Needed)'])
                ]
            ];

            // Create the Note
            ClinicalNote::create([
                'patient_id' => $patient->id,
                'appointment_id' => $appointment->id,
                'user_id' => $clinician->id,
                'template_id' => $template->id,
                'provisional_diagnosis' => $diagnosis,
                'data' => $noteData,
                'created_at' => $apptDate,
                'updated_at' => $apptDate,
            ]);
        }
    }
}