<?php

namespace Database\Seeders;

use App\Models\LabTest;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StoolAnalysisSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function () {
            $testName = 'Stool Routine Examination';
            $category = 'Clinical Pathology';
            $price = 20.00;

            // 1. Create Service (Billing Entity)
            $service = Service::updateOrCreate(
                ['name' => $testName],
                [
                    'code' => '3001',
                    'department' => 'Laboratory',
                    'category' => $category,
                    'specimen_type' => 'Stool',
                    'price' => $price,
                    'status' => 'active'
                ]
            );

            // 2. Create the Main Panel LabTest
            $panel = LabTest::updateOrCreate(
                ['name' => $testName],
                [
                    'service_id' => $service->id,
                    'code' => 'STOOL_RE',
                    'specimen_type' => 'Stool',
                    'tube_type' => 'Stool Cup',
                    'tube_color' => 'Blue/Yellow',
                    'is_panel' => true,
                    'result_type' => 'panel',
                    'template_layout' => 'stool', // Specialized UI
                    'price' => $price,
                ]
            );

            // 3. Define Components
            // We use consolidated components for Parasites and Other Findings to support multi-selection
            $components = [
                // Macroscopic Examination (Gross Appearance)
                ['name' => 'Color', 'options' => ['Brown (normal)', 'Black', 'Pale', 'Green', 'Red']],
                ['name' => 'pH', 'options' => ['Alkaline', 'Acidic']],
                ['name' => 'Consistency', 'options' => ['Formed', 'Semi-formed', 'Loose', 'Watery']],
                ['name' => 'Mucus', 'options' => ['Nil', 'Present']],
                ['name' => 'Odor', 'options' => ['Normal', 'Foul']],
                ['name' => 'Blood (visible)', 'options' => ['Nil', 'Present']],
                ['name' => 'Parasites (visible)', 'options' => ['Nil', 'Present']],

                // Cells
                ['name' => 'RBCs', 'type' => 'text'],
                ['name' => 'Pus Cells (WBCs)', 'type' => 'text'],
                
                // Consolidated Sections
                ['name' => 'Parasites & Helminths', 'type' => 'text'],
                ['name' => 'Other Findings', 'type' => 'text'],
            ];

            // 4. Create/Update Components and Link to Panel
            $panel->tests()->detach(); // Clear existing links

            foreach ($components as $compData) {
                $compTest = LabTest::updateOrCreate(
                    ['name' => $compData['name']],
                    [
                        'code' => strtoupper(str_replace([' ', '(', ')'], ['_', '', ''], $compData['name'])),
                        'result_type' => $compData['type'] ?? 'select',
                        'result_config' => isset($compData['options']) ? ['options' => $compData['options']] : null,
                        'is_panel' => false,
                        'specimen_type' => 'Stool',
                    ]
                );

                // Add to Panel
                $panel->tests()->attach($compTest->id);
            }
        });
    }
}
