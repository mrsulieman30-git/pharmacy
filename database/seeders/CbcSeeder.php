<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LabTest;
use App\Models\ReferenceRange;
use App\Models\Service;
use App\Models\Setting;

class CBCSeeder extends Seeder
{
    public function run()
    {
        // 1. Create the CBC Lab Panel
        $cbc = LabTest::updateOrCreate(
            ['name' => 'Complete Blood Count'],
            [
                'code' => 'CBC-001',
                'category' => 'Hematology',
                'description' => 'Comprehensive evaluation of RBCs, WBCs, and Platelets',
                'template_layout' => 'cbc',
                'is_panel' => true
            ]
        );

        // 2. Link to a Service
        Service::updateOrCreate(
            ['name' => 'Complete Blood Count (CBC)'],
            [
                'code' => 'SRV-CBC',
                'category' => 'Laboratory',
                'price' => 500,
                'status' => 'active',
                // 'lab_test_id' => $cbc->id, // Service model doesn't have lab_test_id, it links by NAME in this system
            ]
        );

        // 3. Components
        $components = [
            ['name' => 'Hb', 'units' => 'g/dL'],
            ['name' => 'RBC', 'units' => 'x10^12/L'],
            ['name' => 'Hct', 'units' => '%'],
            ['name' => 'MCV', 'units' => 'fL'],
            ['name' => 'MCH', 'units' => 'pg'],
            ['name' => 'MCHC', 'units' => 'g/dL'],
            ['name' => 'Platelets', 'units' => 'x10^9/L'],
            ['name' => 'WBC', 'units' => 'x10^9/L'],
            ['name' => 'RDW-CV', 'units' => '%'],
            ['name' => 'RDW-SD', 'units' => 'fL'],
            ['name' => 'MPV', 'units' => 'fL'],
            ['name' => 'PCT', 'units' => '%'],
            
            // Differential %
            ['name' => 'Neutrophils %', 'units' => '%'],
            ['name' => 'Lymphocytes %', 'units' => '%'],
            ['name' => 'Monocytes %', 'units' => '%'],
            ['name' => 'Eosinophils %', 'units' => '%'],
            ['name' => 'Basophils %', 'units' => '%'],
            
            // Differential #
            ['name' => 'Neutrophils #', 'units' => 'x10^9/L'],
            ['name' => 'Lymphocytes #', 'units' => 'x10^9/L'],
            ['name' => 'Monocytes #', 'units' => 'x10^9/L'],
            ['name' => 'Eosinophils #', 'units' => 'x10^9/L'],
            ['name' => 'Basophils #', 'units' => 'x10^9/L'],
        ];

        foreach ($components as $c) {
            $test = LabTest::updateOrCreate(
                ['name' => $c['name']],
                ['units' => $c['units'], 'category' => 'Hematology', 'is_panel' => false]
            );

            // Attach to Panel
            $cbc->tests()->syncWithoutDetaching([$test->id]);

            // Default Ranges
            $this->seedRanges($test);
        }

        // Settings
        Setting::updateOrCreate(['key' => 'lab_cbc_analyzer_type'], ['value' => '5-part']);
        Setting::updateOrCreate(['key' => 'lab_cbc_enabled_params'], ['value' => json_encode(['RDW-SD', 'MPV', 'PCT'])]);
    }

    private function seedRanges($test)
    {
        if ($test->name === 'Hb') {
            $this->addR($test->id, 'Male', 18, 100, 13.0, 17.5);
            $this->addR($test->id, 'Female', 18, 100, 12.0, 15.5);
            $this->addR($test->id, 'All', 0, 1, 14.0, 24.0); // Newborn
            $this->addR($test->id, 'All', 1, 18, 11.5, 14.5);
        } elseif ($test->name === 'RBC') {
            $this->addR($test->id, 'Male', 18, 100, 4.5, 5.9);
            $this->addR($test->id, 'Female', 18, 100, 4.0, 5.2);
        } elseif ($test->name === 'WBC') {
            $this->addR($test->id, 'All', 0, 100, 4.0, 11.0);
        } elseif ($test->name === 'Platelets') {
            $this->addR($test->id, 'All', 0, 100, 150, 450);
        } elseif ($test->name === 'Neutrophils %') {
            $this->addR($test->id, 'All', 0, 100, 40, 75);
        } elseif ($test->name === 'Lymphocytes %') {
            $this->addR($test->id, 'All', 0, 100, 20, 45);
        } elseif ($test->name === 'Monocytes %') {
            $this->addR($test->id, 'All', 0, 100, 2, 10);
        } elseif ($test->name === 'Eosinophils %') {
            $this->addR($test->id, 'All', 0, 100, 1, 6);
        } elseif ($test->name === 'Basophils %') {
            $this->addR($test->id, 'All', 0, 100, 0, 1);
        }
    }

    private function addR($testId, $gender, $ageMin, $ageMax, $low, $high)
    {
        ReferenceRange::updateOrCreate(
            ['lab_test_id' => $testId, 'gender' => $gender, 'age_min' => $ageMin, 'age_max' => $ageMax],
            ['range_low' => $low, 'range_high' => $high]
        );
    }
}
