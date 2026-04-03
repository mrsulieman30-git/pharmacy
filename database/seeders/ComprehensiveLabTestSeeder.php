<?php

namespace Database\Seeders;

use App\Models\LabDepartment;
use App\Models\LabTest;
use App\Models\ReferenceRange;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ComprehensiveLabTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departments = [
            'Hematology' => [
                'prefix' => 'HEM',
                'description' => 'Clinical study of blood and blood-forming tissues.',
                'tests' => [
                    ['name' => 'Hemoglobin', 'units' => 'g/dL', 'male_low' => 13.5, 'male_high' => 17.5, 'female_low' => 12.0, 'female_high' => 15.5, 'tube' => 'Lithium Heparin (Green)', 'color' => 'bg-green-500'],
                    ['name' => 'White Blood Cell Count (WBC)', 'units' => '10^3/µL', 'range_low' => 4.5, 'range_high' => 11.0, 'tube' => 'EDTA (Purple)', 'color' => 'bg-purple-500'],
                    ['name' => 'Red Blood Cell Count (RBC)', 'units' => '10^6/µL', 'male_low' => 4.5, 'male_high' => 5.9, 'female_low' => 4.1, 'female_high' => 5.1],
                    ['name' => 'Platelet Count', 'units' => '10^3/µL', 'range_low' => 150, 'range_high' => 450],
                    ['name' => 'Hematocrit (Hct)', 'units' => '%', 'male_low' => 41, 'male_high' => 50, 'female_low' => 36, 'female_high' => 44],
                    ['name' => 'MCV', 'units' => 'fL', 'range_low' => 80, 'range_high' => 100],
                    ['name' => 'MCH', 'units' => 'pg', 'range_low' => 27, 'range_high' => 33],
                    ['name' => 'MCHC', 'units' => 'g/dL', 'range_low' => 32, 'range_high' => 36],
                    ['name' => 'Blood Group & Rh Type', 'units' => '', 'result_type' => 'Text', 'tube' => 'EDTA (Purple)', 'color' => 'bg-purple-500'],
                    ['name' => 'ESR (Westergren)', 'units' => 'mm/hr', 'male_low' => 0, 'male_high' => 15, 'female_low' => 0, 'female_high' => 20],
                    ['name' => 'Reticulocyte Count', 'units' => '%', 'range_low' => 0.5, 'range_high' => 1.5],
                    ['name' => 'Sickle Cell Screening', 'units' => '', 'result_type' => 'Text'],
                    ['name' => 'Prothrombin Time (PT)', 'units' => 'seconds', 'range_low' => 11, 'range_high' => 13.5, 'tube' => 'Citrate (Light Blue)', 'color' => 'bg-blue-400'],
                    ['name' => 'INR', 'units' => 'ratio', 'range_low' => 0.8, 'range_high' => 1.2, 'tube' => 'Citrate (Light Blue)', 'color' => 'bg-blue-400'],
                    ['name' => 'APTT', 'units' => 'seconds', 'range_low' => 25, 'range_high' => 35],
                ]
            ],
            'Biochemistry' => [
                'prefix' => 'BIO',
                'description' => 'Chemical processes within and relating to living organisms.',
                'tests' => [
                    ['name' => 'Glucose (Fasting)', 'units' => 'mg/dL', 'range_low' => 70, 'range_high' => 99, 'tube' => 'Fluoride (Grey)', 'color' => 'bg-gray-500'],
                    ['name' => 'Glucose (Random)', 'units' => 'mg/dL', 'range_low' => 70, 'range_high' => 140, 'tube' => 'Fluoride (Grey)', 'color' => 'bg-gray-500'],
                    ['name' => 'HbA1c (Glycated Hemoglobin)', 'units' => '%', 'range_low' => 4.0, 'range_high' => 5.6],
                    ['name' => 'Urea', 'units' => 'mg/dL', 'range_low' => 10, 'range_high' => 50, 'tube' => 'Serum (Red/Yellow)', 'color' => 'bg-red-500'],
                    ['name' => 'Creatinine', 'units' => 'mg/dL', 'male_low' => 0.7, 'male_high' => 1.3, 'female_low' => 0.6, 'female_high' => 1.1],
                    ['name' => 'Uric Acid', 'units' => 'mg/dL', 'male_low' => 3.4, 'male_high' => 7.0, 'female_low' => 2.4, 'female_high' => 6.0],
                    ['name' => 'Sodium (Na+)', 'units' => 'mmol/L', 'range_low' => 135, 'range_high' => 145],
                    ['name' => 'Potassium (K+)', 'units' => 'mmol/L', 'range_low' => 3.5, 'range_high' => 5.1],
                    ['name' => 'Chloride (Cl-)', 'units' => 'mmol/L', 'range_low' => 98, 'range_high' => 107],
                    ['name' => 'Total Bilirubin', 'units' => 'mg/dL', 'range_low' => 0.1, 'range_high' => 1.2],
                    ['name' => 'Direct Bilirubin', 'units' => 'mg/dL', 'range_low' => 0, 'range_high' => 0.3],
                    ['name' => 'SGOT (AST)', 'units' => 'U/L', 'range_low' => 8, 'range_high' => 48],
                    ['name' => 'SGPT (ALT)', 'units' => 'U/L', 'range_low' => 7, 'range_high' => 55],
                    ['name' => 'Alkaline Phosphatase (ALP)', 'units' => 'U/L', 'range_low' => 40, 'range_high' => 129],
                    ['name' => 'Albumin', 'units' => 'g/dL', 'range_low' => 3.5, 'range_high' => 5.2],
                    ['name' => 'Total Protein', 'units' => 'g/dL', 'range_low' => 6.3, 'range_high' => 7.9],
                    ['name' => 'Total Cholesterol', 'units' => 'mg/dL', 'range_low' => 125, 'range_high' => 200],
                    ['name' => 'Triglycerides', 'units' => 'mg/dL', 'range_low' => 0, 'range_high' => 150],
                    ['name' => 'HDL Cholesterol', 'units' => 'mg/dL', 'range_low' => 40, 'range_high' => 60],
                    ['name' => 'LDL Cholesterol', 'units' => 'mg/dL', 'range_low' => 0, 'range_high' => 100],
                    ['name' => 'Calcium (Total)', 'units' => 'mg/dL', 'range_low' => 8.5, 'range_high' => 10.5],
                ]
            ],
            'Immunology' => [
                'prefix' => 'IMM',
                'description' => 'Physiological functioning and disorders of the immune system.',
                'tests' => [
                    ['name' => 'HBsAg (Hepatitis B)', 'units' => '', 'result_type' => 'Text', 'tube' => 'Serum (Red)', 'color' => 'bg-red-500'],
                    ['name' => 'HCV Antibody', 'units' => '', 'result_type' => 'Text'],
                    ['name' => 'HIV 1/2 Antibody', 'units' => '', 'result_type' => 'Text'],
                    ['name' => 'VDRL / Syphilis Screening', 'units' => '', 'result_type' => 'Text'],
                    ['name' => 'CRP (C-Reactive Protein)', 'units' => 'mg/L', 'range_low' => 0, 'range_high' => 10],
                    ['name' => 'RA Factor (Rheumatoid)', 'units' => 'IU/mL', 'range_low' => 0, 'range_high' => 14],
                    ['name' => 'ASO Titer', 'units' => 'IU/mL', 'range_low' => 0, 'range_high' => 200],
                    ['name' => 'Brucella Ab (Rose Bengal)', 'units' => '', 'result_type' => 'Text'],
                    ['name' => 'Widal Test', 'units' => '', 'result_type' => 'Text'],
                ]
            ],
            'Microbiology' => [
                'prefix' => 'MIC',
                'description' => 'Study of microscopic organisms.',
                'tests' => [
                    ['name' => 'Urine Culture & Sensitivity', 'result_type' => 'Text', 'specimen' => 'Mid-stream Urine', 'description' => 'Isolation and identification of urinary tract pathogens.'],
                    ['name' => 'Stool Culture', 'result_type' => 'Text', 'specimen' => 'Feces'],
                    ['name' => 'Blood Culture', 'result_type' => 'Text', 'specimen' => 'Whole Blood'],
                    ['name' => 'Gram Stain', 'result_type' => 'Text', 'specimen' => 'Swab/Body Fluid'],
                    ['name' => 'AFB (Acid Fast Bacilli) Smear', 'result_type' => 'Text', 'specimen' => 'Sputum'],
                ]
            ],
            'Clinical Pathology' => [
                'prefix' => 'CPH',
                'description' => 'Analysis of bodily fluids and tissues.',
                'tests' => [
                    ['name' => 'Urinalysis (Complete)', 'units' => '', 'is_panel' => true, 'specimen' => 'Urine'],
                    ['name' => 'Stool Analysis (General)', 'units' => '', 'is_panel' => true, 'specimen' => 'Feces'],
                    ['name' => 'Pregnancy Test (Urine)', 'units' => '', 'result_type' => 'Text', 'is_pregnancy_test' => true],
                    ['name' => 'Urine Microalbumin', 'units' => 'mg/L', 'range_low' => 0, 'range_high' => 20],
                ]
            ],
            'Hormones' => [
                'prefix' => 'HRM',
                'description' => 'Endocrine and hormonal studies.',
                'tests' => [
                    ['name' => 'TSH (Thyroid Stimulating Hormone)', 'units' => 'µIU/mL', 'range_low' => 0.27, 'range_high' => 4.2, 'tube' => 'Serum (Red/Yellow)', 'color' => 'bg-red-500'],
                    ['name' => 'Free T4 (Thyroxine)', 'units' => 'ng/dL', 'range_low' => 0.93, 'range_high' => 1.7],
                    ['name' => 'Free T3', 'units' => 'pg/mL', 'range_low' => 2.0, 'range_high' => 4.4],
                    ['name' => 'Prolactin', 'units' => 'ng/mL', 'male_low' => 4, 'male_high' => 15, 'female_low' => 5, 'female_high' => 23],
                    ['name' => 'Beta-hCG (Quantitative)', 'units' => 'mIU/mL', 'range_low' => 0, 'range_high' => 5],
                    ['name' => 'PSA (Total)', 'units' => 'ng/mL', 'range_low' => 0, 'range_high' => 4],
                ]
            ]
        ];

        DB::transaction(function () use ($departments) {
            foreach ($departments as $deptName => $deptData) {
                // 1. Create/Update Lab Department
                $department = LabDepartment::updateOrCreate(
                    ['name' => $deptName],
                    ['description' => $deptData['description']]
                );

                $prefix = $deptData['prefix'];

                foreach ($deptData['tests'] as $index => $testData) {
                    $testName = $testData['name'];
                    $code = $prefix . '-' . str_pad($index + 1, 3, '0', STR_PAD_LEFT);

                    // 2. Create/Update Service (for billing)
                    $service = Service::updateOrCreate(
                        ['name' => $testName],
                        [
                            'code' => $code,
                            'price' => $testData['price'] ?? 10.00, // Default price
                            'department' => 'Laboratory',
                            'category' => $deptName,
                            'specimen_type' => $testData['specimen'] ?? 'Whole Blood',
                            'units' => $testData['units'] ?? '',
                            'status' => 'Active',
                        ]
                    );

                    // 3. Create/Update LabTest
                    $labTest = LabTest::updateOrCreate(
                        ['name' => $testName],
                        [
                            'service_id' => $service->id,
                            'lab_department_id' => $department->id,
                            'code' => $code,
                            'description' => $testData['description'] ?? "Clinical $testName test.",
                            'specimen_type' => $testData['specimen'] ?? 'Whole Blood',
                            'tube_type' => $testData['tube'] ?? 'EDTA (Purple)',
                            'tube_color' => $testData['color'] ?? 'bg-purple-500',
                            'units' => $testData['units'] ?? '',
                            'result_type' => $testData['result_type'] ?? 'Numeric',
                            'is_panel' => $testData['is_panel'] ?? false,
                            'is_pregnancy_test' => $testData['is_pregnancy_test'] ?? false,
                            'price' => $service->price,
                        ]
                    );

                    // 4. Create Reference Ranges
                    if ($labTest->result_type === 'Numeric') {
                        // Remove existing ranges if we are re-seeding to ensure fresh data
                        $labTest->referenceRanges()->delete();

                        if (isset($testData['range_low'])) {
                            // General range
                            ReferenceRange::create([
                                'lab_test_id' => $labTest->id,
                                'gender' => 'All',
                                'age_min' => 0,
                                'age_max' => 120,
                                'range_low' => $testData['range_low'],
                                'range_high' => $testData['range_high'],
                            ]);
                        }

                        if (isset($testData['male_low'])) {
                            // Specific male range
                            ReferenceRange::create([
                                'lab_test_id' => $labTest->id,
                                'gender' => 'Male',
                                'age_min' => 15,
                                'age_max' => 120,
                                'range_low' => $testData['male_low'],
                                'range_high' => $testData['male_high'],
                            ]);
                        }

                        if (isset($testData['female_low'])) {
                            // Specific female range
                            ReferenceRange::create([
                                'lab_test_id' => $labTest->id,
                                'gender' => 'Female',
                                'age_min' => 15,
                                'age_max' => 120,
                                'range_low' => $testData['female_low'],
                                'range_high' => $testData['female_high'],
                            ]);
                        }
                    }
                }
            }

            // 5. Setup Specialized Panels
            $this->setupPanels();
        });
    }

    private function setupPanels()
    {
        // 5.1 Complete Blood Count (CBC)
        $cbcService = Service::updateOrCreate(
            ['name' => 'Complete Blood Count (CBC)'],
            [
                'code' => 'HEM-CBC',
                'price' => 25.00,
                'department' => 'Laboratory',
                'category' => 'Hematology',
                'specimen_type' => 'Whole Blood',
                'status' => 'Active',
            ]
        );

        $cbc = LabTest::updateOrCreate(
            ['name' => 'Complete Blood Count (CBC)'],
            [
                'service_id' => $cbcService->id,
                'lab_department_id' => LabDepartment::where('name', 'Hematology')->first()->id,
                'code' => 'HEM-CBC',
                'is_panel' => true,
                'result_type' => 'Panel',
                'tube_type' => 'EDTA (Purple)',
                'tube_color' => 'bg-purple-500',
            ]
        );

        $cbcComponents = [
            'Hemoglobin', 'White Blood Cell Count (WBC)', 'Red Blood Cell Count (RBC)', 
            'Hematocrit (Hct)', 'Platelet Count', 'MCV', 'MCH', 'MCHC'
        ];
        
        $componentIds = LabTest::whereIn('name', $cbcComponents)->pluck('id');
        $cbc->tests()->sync($componentIds);

        // 5.2 Liver Function Test (LFT)
        $lftService = Service::updateOrCreate(
            ['name' => 'Liver Function Test (LFT)'],
            [
                'code' => 'BIO-LFT',
                'price' => 35.00,
                'department' => 'Laboratory',
                'category' => 'Biochemistry',
                'specimen_type' => 'Serum',
                'status' => 'Active',
            ]
        );

        $lft = LabTest::updateOrCreate(
            ['name' => 'Liver Function Test (LFT)'],
            [
                'service_id' => $lftService->id,
                'lab_department_id' => LabDepartment::where('name', 'Biochemistry')->first()->id,
                'code' => 'BIO-LFT',
                'is_panel' => true,
                'result_type' => 'Panel',
                'tube_type' => 'Serum (Red/Yellow)',
                'tube_color' => 'bg-red-500',
            ]
        );

        $lftComponents = [
            'Total Bilirubin', 'Direct Bilirubin', 'SGOT (AST)', 'SGPT (ALT)', 
            'Alkaline Phosphatase (ALP)', 'Albumin', 'Total Protein'
        ];
        
        $lftComponentIds = LabTest::whereIn('name', $lftComponents)->pluck('id');
        $lft->tests()->sync($lftComponentIds);

        // 5.3 Renal Profile
        $renalService = Service::updateOrCreate(
            ['name' => 'Renal Function Profile'],
            [
                'code' => 'BIO-RFP',
                'price' => 30.00,
                'department' => 'Laboratory',
                'category' => 'Biochemistry',
                'status' => 'Active',
            ]
        );

        $renal = LabTest::updateOrCreate(
            ['name' => 'Renal Function Profile'],
            [
                'service_id' => $renalService->id,
                'lab_department_id' => LabDepartment::where('name', 'Biochemistry')->first()->id,
                'code' => 'BIO-RFP',
                'is_panel' => true,
            ]
        );

        $renalComponents = ['Urea', 'Creatinine', 'Uric Acid', 'Sodium (Na+)', 'Potassium (K+)', 'Chloride (Cl-)'];
        $renalComponentIds = LabTest::whereIn('name', $renalComponents)->pluck('id');
        $renal->tests()->sync($renalComponentIds);

        // 5.4 Lipid Profile
        $lipidService = Service::updateOrCreate(
            ['name' => 'Lipid Profile'],
            [
                'code' => 'BIO-LIP',
                'price' => 40.00,
                'department' => 'Laboratory',
                'category' => 'Biochemistry',
                'status' => 'Active',
            ]
        );

        $lipid = LabTest::updateOrCreate(
            ['name' => 'Lipid Profile'],
            [
                'service_id' => $lipidService->id,
                'lab_department_id' => LabDepartment::where('name', 'Biochemistry')->first()->id,
                'code' => 'BIO-LIP',
                'is_panel' => true,
            ]
        );

        $lipidComponents = ['Total Cholesterol', 'Triglycerides', 'HDL Cholesterol', 'LDL Cholesterol'];
        $lipidComponentIds = LabTest::whereIn('name', $lipidComponents)->pluck('id');
        $lipid->tests()->sync($lipidComponentIds);
    }
}
