<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Service;
use App\Models\LabTest;
use Illuminate\Support\Facades\DB;

class CbcSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Creates 30 individual Hematology tests (CBC parameters) as standalone services.
     */
    public function run(): void
    {
        DB::transaction(function () {

            // 1. Define All 30 Parameters with Detailed Ranges
            // Note: 'type' and 'config' match the new database columns
            $parameters = [
                // --- 1. WBC ---
                [
                    'name' => 'White Blood Cell Count',
                    'short' => 'WBC',
                    'units' => '10^9/L',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 0.003, 'l' => 9.0, 'h' => 30.0, 'cl' => 2.0, 'ch' => 40.0], // Newborn (0-1d)
                        ['g' => 'All', 'min' => 0.08, 'max' => 1, 'l' => 6.0, 'h' => 17.5, 'cl' => 2.0, 'ch' => 30.0], // Infant
                        ['g' => 'All', 'min' => 1, 'max' => 6, 'l' => 5.0, 'h' => 15.0, 'cl' => 2.0, 'ch' => 30.0], // Child 1-6
                        ['g' => 'All', 'min' => 6, 'max' => 18, 'l' => 4.5, 'h' => 13.5, 'cl' => 2.0, 'ch' => 30.0], // Child 6-18
                        ['g' => 'All', 'min' => 18, 'max' => 65, 'l' => 4.0, 'h' => 11.0, 'cl' => 2.0, 'ch' => 30.0], // Adult
                        ['g' => 'All', 'min' => 65, 'max' => 120, 'l' => 3.5, 'h' => 10.5, 'cl' => 2.0, 'ch' => 30.0], // Elderly
                    ]
                ],
                // --- 2. RBC ---
                [
                    'name' => 'Red Blood Cell Count',
                    'short' => 'RBC',
                    'units' => '10^12/L',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 0.003, 'l' => 4.0, 'h' => 6.6],
                        ['g' => 'All', 'min' => 0, 'max' => 1, 'l' => 4.0, 'h' => 5.5],
                        ['g' => 'All', 'min' => 1, 'max' => 10, 'l' => 3.9, 'h' => 5.3],
                        ['g' => 'Male', 'min' => 18, 'max' => 120, 'l' => 4.7, 'h' => 6.1],
                        ['g' => 'Female', 'min' => 18, 'max' => 120, 'l' => 4.2, 'h' => 5.4],
                    ]
                ],
                // --- 3. Hemoglobin (HGB) ---
                [
                    'name' => 'Hemoglobin',
                    'short' => 'HGB',
                    'units' => 'g/dL',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 0.003, 'l' => 14.0, 'h' => 22.0, 'cl' => 7.0, 'ch' => 24.0],
                        ['g' => 'All', 'min' => 0.08, 'max' => 1, 'l' => 11.0, 'h' => 13.0, 'cl' => 7.0, 'ch' => 20.0],
                        ['g' => 'All', 'min' => 1, 'max' => 10, 'l' => 11.5, 'h' => 14.5, 'cl' => 7.0, 'ch' => 20.0],
                        ['g' => 'Male', 'min' => 10, 'max' => 18, 'l' => 13.0, 'h' => 16.0, 'cl' => 7.0, 'ch' => 20.0],
                        ['g' => 'Female', 'min' => 10, 'max' => 18, 'l' => 12.0, 'h' => 15.0, 'cl' => 7.0, 'ch' => 20.0],
                        ['g' => 'Male', 'min' => 18, 'max' => 65, 'l' => 13.5, 'h' => 17.5, 'cl' => 6.5, 'ch' => 21.0],
                        ['g' => 'Female', 'min' => 18, 'max' => 65, 'l' => 12.0, 'h' => 16.0, 'cl' => 6.5, 'ch' => 21.0],
                        ['g' => 'All', 'min' => 65, 'max' => 120, 'l' => 11.5, 'h' => 16.0],
                    ]
                ],
                // --- 4. Hematocrit (HCT) ---
                [
                    'name' => 'Hematocrit',
                    'short' => 'HCT',
                    'units' => '%',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 0.003, 'l' => 45.0, 'h' => 67.0],
                        ['g' => 'All', 'min' => 0.08, 'max' => 1, 'l' => 32.0, 'h' => 40.0],
                        ['g' => 'All', 'min' => 1, 'max' => 10, 'l' => 34.0, 'h' => 40.0],
                        ['g' => 'Male', 'min' => 18, 'max' => 120, 'l' => 40.0, 'h' => 54.0, 'cl' => 21.0, 'ch' => 60.0],
                        ['g' => 'Female', 'min' => 18, 'max' => 120, 'l' => 36.0, 'h' => 47.0, 'cl' => 21.0, 'ch' => 60.0],
                    ]
                ],
                // --- 5. MCV ---
                [
                    'name' => 'Mean Corpuscular Volume',
                    'short' => 'MCV',
                    'units' => 'fL',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 0.003, 'l' => 95.0, 'h' => 121.0],
                        ['g' => 'All', 'min' => 0.16, 'max' => 0.5, 'l' => 80.0, 'h' => 100.0],
                        ['g' => 'All', 'min' => 1, 'max' => 10, 'l' => 72.0, 'h' => 90.0],
                        ['g' => 'All', 'min' => 18, 'max' => 120, 'l' => 80.0, 'h' => 100.0],
                    ]
                ],
                // --- 6. MCH ---
                [
                    'name' => 'Mean Corpuscular Hemoglobin',
                    'short' => 'MCH',
                    'units' => 'pg',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 0.003, 'l' => 31.0, 'h' => 37.0],
                        ['g' => 'All', 'min' => 1, 'max' => 10, 'l' => 24.0, 'h' => 30.0],
                        ['g' => 'All', 'min' => 18, 'max' => 120, 'l' => 27.0, 'h' => 33.0],
                    ]
                ],
                // --- 7. MCHC ---
                [
                    'name' => 'Mean Corpuscular Hgb Conc.',
                    'short' => 'MCHC',
                    'units' => 'g/dL',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 120, 'l' => 32.0, 'h' => 36.0],
                    ]
                ],
                // --- 8. RDW-CV ---
                [
                    'name' => 'Red Cell Dist. Width (CV)',
                    'short' => 'RDW-CV',
                    'units' => '%',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 120, 'l' => 11.5, 'h' => 14.5],
                    ]
                ],
                // --- 9. RDW-SD ---
                [
                    'name' => 'Red Cell Dist. Width (SD)',
                    'short' => 'RDW-SD',
                    'units' => 'fL',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 120, 'l' => 39.0, 'h' => 46.0],
                    ]
                ],
                // --- 10. Platelets (PLT) ---
                [
                    'name' => 'Platelet Count',
                    'short' => 'PLT',
                    'units' => '10^9/L',
                    'type' => 'number',
                    'config' => ['decimals' => false],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 0.003, 'l' => 150.0, 'h' => 450.0, 'cl' => 50.0, 'ch' => 1000.0],
                        ['g' => 'All', 'min' => 0.08, 'max' => 1, 'l' => 150.0, 'h' => 400.0, 'cl' => 50.0, 'ch' => 1000.0],
                        ['g' => 'All', 'min' => 1, 'max' => 10, 'l' => 150.0, 'h' => 400.0, 'cl' => 50.0, 'ch' => 1000.0],
                        ['g' => 'All', 'min' => 18, 'max' => 120, 'l' => 150.0, 'h' => 400.0, 'cl' => 50.0, 'ch' => 1000.0],
                    ]
                ],
                // --- 11. MPV ---
                [
                    'name' => 'Mean Platelet Volume',
                    'short' => 'MPV',
                    'units' => 'fL',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 120, 'l' => 7.5, 'h' => 11.5],
                    ]
                ],
                // --- 12. PDW ---
                [
                    'name' => 'Platelet Distribution Width',
                    'short' => 'PDW',
                    'units' => '%',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 120, 'l' => 10.0, 'h' => 18.0],
                    ]
                ],
                // --- 13. P-LCR ---
                [
                    'name' => 'Platelet Large Cell Ratio',
                    'short' => 'P-LCR',
                    'units' => '%',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 120, 'l' => 15.0, 'h' => 35.0],
                    ]
                ],
                // --- 14. PCT ---
                [
                    'name' => 'Plateletcrit',
                    'short' => 'PCT',
                    'units' => '%',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 120, 'l' => 0.19, 'h' => 0.38],
                    ]
                ],

                // --- DIFFERENTIAL (NEUT) ---
                [
                    'name' => 'Neutrophils %',
                    'short' => 'NEUT%',
                    'units' => '%',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 0.003, 'l' => 50.0, 'h' => 70.0],
                        ['g' => 'All', 'min' => 0.08, 'max' => 1, 'l' => 20.0, 'h' => 40.0],
                        ['g' => 'All', 'min' => 1, 'max' => 6, 'l' => 30.0, 'h' => 50.0],
                        ['g' => 'All', 'min' => 18, 'max' => 120, 'l' => 40.0, 'h' => 70.0],
                    ]
                ],
                [
                    'name' => 'Neutrophils Absolute',
                    'short' => 'NEUT#',
                    'units' => '10^9/L',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 120, 'l' => 1.5, 'h' => 7.5, 'cl' => 0.5, 'ch' => 20.0],
                    ]
                ],

                // --- DIFFERENTIAL (LYMPH) ---
                [
                    'name' => 'Lymphocytes %',
                    'short' => 'LYMPH%',
                    'units' => '%',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 0.003, 'l' => 20.0, 'h' => 40.0],
                        ['g' => 'All', 'min' => 0.08, 'max' => 1, 'l' => 45.0, 'h' => 65.0],
                        ['g' => 'All', 'min' => 1, 'max' => 6, 'l' => 40.0, 'h' => 60.0],
                        ['g' => 'All', 'min' => 18, 'max' => 120, 'l' => 20.0, 'h' => 45.0],
                    ]
                ],
                [
                    'name' => 'Lymphocytes Absolute',
                    'short' => 'LYMPH#',
                    'units' => '10^9/L',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 120, 'l' => 1.0, 'h' => 4.0],
                    ]
                ],

                // --- DIFFERENTIAL (MONO) ---
                [
                    'name' => 'Monocytes %',
                    'short' => 'MONO%',
                    'units' => '%',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 120, 'l' => 2.0, 'h' => 10.0],
                    ]
                ],
                [
                    'name' => 'Monocytes Absolute',
                    'short' => 'MONO#',
                    'units' => '10^9/L',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 120, 'l' => 0.2, 'h' => 1.0],
                    ]
                ],

                // --- DIFFERENTIAL (EOS) ---
                [
                    'name' => 'Eosinophils %',
                    'short' => 'EOS%',
                    'units' => '%',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 120, 'l' => 1.0, 'h' => 6.0],
                    ]
                ],
                [
                    'name' => 'Eosinophils Absolute',
                    'short' => 'EOS#',
                    'units' => '10^9/L',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 120, 'l' => 0.05, 'h' => 0.5],
                    ]
                ],

                // --- DIFFERENTIAL (BASO) ---
                [
                    'name' => 'Basophils %',
                    'short' => 'BASO%',
                    'units' => '%',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 120, 'l' => 0.0, 'h' => 1.0],
                    ]
                ],
                [
                    'name' => 'Basophils Absolute',
                    'short' => 'BASO#',
                    'units' => '10^9/L',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 120, 'l' => 0.01, 'h' => 0.1],
                    ]
                ],

                // --- Immature Granulocytes ---
                [
                    'name' => 'Immature Granulocytes %',
                    'short' => 'IG%',
                    'units' => '%',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 0.003, 'l' => 0.0, 'h' => 2.0], // Newborn
                        ['g' => 'All', 'min' => 18, 'max' => 120, 'l' => 0.0, 'h' => 0.5], // Adult
                    ]
                ],
                [
                    'name' => 'Immature Granulocytes #',
                    'short' => 'IG#',
                    'units' => '10^9/L',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 120, 'l' => 0.0, 'h' => 0.03],
                    ]
                ],

                // --- NRBC ---
                [
                    'name' => 'Nucleated RBC',
                    'short' => 'NRBC',
                    'units' => '/100 WBC',
                    'type' => 'number',
                    'config' => ['decimals' => false],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 0.003, 'l' => 0.0, 'h' => 10.0], // Newborn
                        ['g' => 'All', 'min' => 1, 'max' => 120, 'l' => 0.0, 'h' => 0.0], // Child/Adult
                    ]
                ],
                [
                    'name' => 'Nucleated RBC Absolute',
                    'short' => 'NRBC#',
                    'units' => '10^9/L',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0, 'max' => 120, 'l' => 0.0, 'h' => 0.0],
                    ]
                ],

                // --- Reticulocytes ---
                [
                    'name' => 'Reticulocyte Count %',
                    'short' => 'RETIC%',
                    'units' => '%',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                        ['g' => 'All', 'min' => 0.08, 'max' => 1, 'l' => 2.0, 'h' => 6.0], // Infant
                        ['g' => 'All', 'min' => 18, 'max' => 120, 'l' => 0.5, 'h' => 2.5], // Adult
                    ]
                ],
                 [
                    'name' => 'Reticulocyte Count #',
                    'short' => 'RETIC#',
                    'units' => '10^9/L',
                    'type' => 'number',
                    'config' => ['decimals' => true],
                    'ranges' => [
                         ['g' => 'All', 'min' => 18, 'max' => 120, 'l' => 25.0, 'h' => 100.0], // Approx adult abs
                    ]
                ],
            ];

            $baseCode = 1000; // Hematology prefix starts at 10xx

            foreach ($parameters as $param) {
                $baseCode++; // Simple sequential code for services
                $serviceCode = (string)$baseCode;

                // 1. Create Service (Standalone)
                // Checks existing name to prevent duplicates if re-run
                $service = Service::firstOrCreate(
                    ['name' => $param['name']],
                    [
                        'code' => $serviceCode,
                        'price' => 5.00,
                        'description' => $param['name'],
                        'department' => 'Laboratory',
                        'category' => 'Hematology',
                        'specimen_type' => 'Whole Blood (EDTA)',
                        'units' => $param['units'],
                        'status' => 'active'
                    ]
                );

                // 2. Create LabTest Definition
                $test = LabTest::updateOrCreate(
                    ['name' => $param['name']],
                    [
                        'code' => $param['short'],
                        'units' => $param['units'],
                        'is_panel' => false,
                        'description' => $param['name'],
                        'specimen_type' => 'Whole Blood (EDTA)',
                        'tube_color' => 'Lavender',
                        'tube_type' => 'EDTA',
                        'result_type' => $param['type'],
                        'result_config' => $param['config'],
                        // 'price' removed to fix error
                    ]
                );

                // 3. Add Ranges (Clear old to prevent duplication)
                DB::table('reference_ranges')->where('lab_test_id', $test->id)->delete();

                foreach ($param['ranges'] as $r) {
                    DB::table('reference_ranges')->insert([
                        'lab_test_id' => $test->id,
                        'gender' => $r['g'],
                        'age_min' => $r['min'],
                        'age_max' => $r['max'],
                        'range_low' => $r['l'],
                        'range_high' => $r['h'],
                        'critical_low' => $r['cl'] ?? null,
                        'critical_high' => $r['ch'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }
}
