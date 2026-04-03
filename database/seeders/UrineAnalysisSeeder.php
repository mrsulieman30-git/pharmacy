<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LabTest;
use App\Models\Service;

class UrineAnalysisSeeder extends Seeder
{
    public function run()
    {
        \Illuminate\Support\Facades\DB::transaction(function () {
            // 1. Deactivate old/conflicting Urine services to clear the list
            \App\Models\Service::where('name', 'like', '%Urine%')
                ->where('name', '!=', 'Urine Analysis')
                ->update(['status' => 'inactive']);
            
            \App\Models\Service::where('name', 'Urine Analysis (General)')
                ->update(['status' => 'inactive']);

            $testName = 'Urine Analysis';
            $category = 'Clinical Pathology';
            $price = 150.00;

            // 2. Create Service (Billing Entity) - ID 21 will be hijacked if it exists
            $service = \App\Models\Service::updateOrCreate(
                ['name' => $testName],
                [
                    'code' => '3002',
                    'department' => 'Laboratory',
                    'category' => $category,
                    'specimen_type' => 'Urine',
                    'price' => $price,
                    'status' => 'active'
                ]
            );

            // 3. Create the Main Panel LabTest (NAME MUST MATCH SERVICE NAME)
            $panel = LabTest::updateOrCreate(
                ['name' => $testName],
                [
                    'service_id' => $service->id,
                    'code' => 'URINE_RE',
                    'specimen_type' => 'Urine',
                    'tube_type' => 'Urine Cup',
                    'tube_color' => 'Yellow',
                    'is_panel' => true,
                    'result_type' => 'panel',
                    'template_layout' => 'urine', // Specialized UI
                    'price' => $price,
                ]
            );

            // 4. Define Components
            $components = [
                ['name' => 'Color', 'options' => ['Straw', 'Yellow', 'Amber', 'Red', 'Dark', 'Other']],
                ['name' => 'Appearance', 'options' => ['Clear', 'Sl. Cloudy', 'Cloudy', 'Turbid']],
                ['name' => 'Odor', 'options' => ['Aromatic', 'Foul', 'Ammoniacal', 'Sweet']],
                ['name' => 'Specific Gravity', 'type' => 'text'],
                ['name' => 'pH', 'options' => ['5.0', '5.5', '6.0', '6.5', '7.0', '7.5', '8.0']],
                ['name' => 'Protein', 'options' => ['Nil', 'Trace', '+', '++', '+++', '++++']],
                ['name' => 'Glucose', 'options' => ['Nil', 'Trace', '+', '++', '+++', '++++']],
                ['name' => 'Ketones', 'options' => ['Nil', 'Trace', '+', '++', '+++', '++++']],
                ['name' => 'Bilirubin', 'options' => ['Nil', '+', '++', '+++']],
                ['name' => 'Urobilinogen', 'options' => ['Normal', 'Increased']],
                ['name' => 'Blood / Hb', 'options' => ['Nil', 'Trace', '+', '++', '+++']],
                ['name' => 'Nitrite', 'options' => ['Negative', 'Positive']],
                ['name' => 'Leukocyte Esterase', 'options' => ['Negative', 'Trace', '+', '++', '+++']],
                ['name' => 'RBCs', 'type' => 'text'],
                ['name' => 'Pus Cells (WBCs)', 'type' => 'text'],
                ['name' => 'Epithelial Cells', 'options' => ['Nil', 'Few', 'Moderate', 'Many']],
                ['name' => 'Crystals', 'options' => ['Nil', 'Calcium Oxalate', 'Uric Acid', 'Triple Phosphate', 'Amorphous Urates', 'Amorphous Phosphates']],
                ['name' => 'Casts', 'options' => ['Nil', 'Hyaline', 'Granular', 'RBC Casts', 'WBC Casts', 'Waxy Casts']],
                ['name' => 'Bacteria', 'options' => ['Nil', 'Few', 'Moderate', 'Many']],
                ['name' => 'Yeast Cells', 'options' => ['Nil', 'Present']],
                ['name' => 'Parasites', 'options' => ['Nil', 'Seen (Ova)', 'Seen (Other)']],
                ['name' => 'Others (Microscopic)', 'type' => 'text'],
            ];

            // 5. Create/Update Components and Link to Panel
            $panel->tests()->detach(); 

            foreach ($components as $compData) {
                $compTest = LabTest::updateOrCreate(
                    ['name' => $compData['name']],
                    [
                        'code' => strtoupper(str_replace([' ', '(', ')', '/'], ['_', '', '', ''], $compData['name'])),
                        'result_type' => isset($compData['options']) ? 'select' : ($compData['type'] ?? 'text'),
                        'result_config' => isset($compData['options']) ? ['options' => $compData['options']] : null,
                        'is_panel' => false,
                        'specimen_type' => 'Urine',
                    ]
                );
                $panel->tests()->attach($compTest->id);
            }
        });
    }
}
