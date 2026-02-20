<?php

namespace Database\Seeders;

use App\Models\LabTest;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UrineAnalysisSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function () {
            // 1. Define Test Details
            $testName = 'Urine Analysis (General)';
            $category = 'Clinical Pathology';
            $price = 15.00; // Adjust as needed

            // 2. Create or Update the Service (Billing Entity)
            $service = Service::firstOrCreate(
                ['name' => $testName],
                [
                    'code' => '2201', // '22' prefix for Urinalysis
                    'department' => 'Laboratory',
                    'category' => $category,
                    'specimen_type' => 'Urine',
                    'units' => null,
                    'price' => $price,
                    'status' => 'active'
                ]
            );

            // 3. Create or Update the LabTest Definition (Clinical Entity)
            $labTest = LabTest::updateOrCreate(
                ['name' => $testName],
                [
                    'service_id' => $service->id,
                    'code' => '2201',
                    'category' => $category,
                    'specimen_type' => 'Urine',
                    'tube_type' => 'Urine Cup',
                    'tube_color' => 'Yellow',

                    // CRITICAL SETTINGS FOR URINE MODAL
                    'is_panel' => false, // It's a single orderable item that opens a complex form
                    'is_pregnancy_test' => false,
                    'template_layout' => 'urine', // <--- This triggers the special modal

                    'result_type' => 'text', // The JSON result is stored as text
                    'result_config' => null,
                    'price' => $price,
                ]
            );

            // 4. Optional: Add Reference Ranges (though Urine logic handles most internally)
            // Clearing old ranges to ensure clean state
            $labTest->referenceRanges()->delete();

            $labTest->referenceRanges()->createMany([
                [
                    'gender' => 'All',
                    'age_min' => 0,
                    'age_max' => 120,
                    'range_low' => null,
                    'range_high' => null,
                    'critical_low' => null,
                    'critical_high' => null,
                    // Urine specific notes often go here if needed
                ]
            ]);
        });
    }
}
