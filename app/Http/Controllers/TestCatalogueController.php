<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\LabTest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class TestCatalogueController extends Controller
{
    /**
     * Shared form data for creating/editing lab tests.
     */
    private function getLabFormData(): array
    {
        $inventoryItems = \App\Models\LabInventoryItem::select('id', 'name', 'unit', 'quantity_in_stock', 'brand')->get();
        $labDepartments = \App\Models\LabDepartment::where('is_active', true)->orderBy('name')->get();

        return [
            'specimenTypes' => [
                'Blood', 'Plasma', 'Urine', 'Stool', 'CSF', 'Swab',
                'Sputum', 'Tissue', 'Fluid', 'Whole Blood (EDTA)', 'Serum'
            ],
            'units' => [
                'mg/dL', 'g/dL', 'mmol/L', 'U/L', 'cells/mcL', '%',
                'pg/mL', 'iui/ml', 'ng/mL', '10^9/L', '10^12/L',
                'fL', 'pg', 'deg', 'sec', 'IU/L', 'fl', '/hpf', 'titre'
            ],
            'resultTypes' => [
                ['value' => 'number', 'label' => 'Quantitative (Numeric Range)'],
                ['value' => 'select', 'label' => 'Qualitative (Select Options)'],
                ['value' => 'text', 'label' => 'Descriptive (Free Text)'],
            ],
            'inventoryItems' => $inventoryItems,
            'labCategories' => [
                'Hematology' => ['CBC', 'Coagulation'],
                'Biochemistry' => ['LFT', 'RFT', 'Lipids', 'Cardiac', 'Electrolytes'],
                'Clinical Pathology' => ['Urine Analysis', 'Stool Analysis', 'Semen Analysis', 'Fluids'],
                'Microbiology' => ['Bacteriology', 'Mycology', 'Parasitology', 'Virology', 'Serology', 'Culture'],
                'Molecular Diagnostics' => ['PCR', 'Viral load'],
                'Pathology' => ['Histopathology', 'Cytology'],
                'Blood Bank' => ['Immunohematology', 'Components'],
                'Serology' => ['Infectious', 'Hormones', 'Tumor Markers'],
                'Support Departments' => ['Phlebotomy', 'Inventory']
            ],
            'tubeTypes' => [
                ['name' => 'EDTA (Purple)', 'color' => 'bg-purple-600', 'value' => 'EDTA'],
                ['name' => 'Red (Plain)', 'color' => 'bg-red-600', 'value' => 'Serum'],
                ['name' => 'Yellow (Gel)', 'color' => 'bg-yellow-500', 'value' => 'Serum Gel'],
                ['name' => 'Grey (Fluoride)', 'color' => 'bg-gray-500', 'value' => 'Glucose'],
                ['name' => 'Blue (Citrate)', 'color' => 'bg-blue-400', 'value' => 'Citrate'],
                ['name' => 'ESR (Black)', 'color' => 'bg-black', 'value' => 'ESR', 'type' => 'thin'],
                ['name' => 'Heparin (Green)', 'color' => 'bg-green-600', 'value' => 'Heparin'],
                ['name' => 'Urine Cup', 'color' => 'bg-yellow-200', 'value' => 'Urine', 'type' => 'cup'],
                ['name' => 'Stool Container', 'color' => 'bg-yellow-800', 'value' => 'Stool', 'type' => 'cup'],
                ['name' => 'Swab Container', 'color' => 'bg-white border-gray-400', 'value' => 'Swab', 'type' => 'cup'],
                ['name' => 'Sterile Container', 'color' => 'bg-gray-200', 'value' => 'Sterile', 'type' => 'cup'],
            ],
            // Active single tests available for panel building
            'availableTests' => LabTest::where('is_panel', false)
                ->join('services', 'lab_tests.service_id', '=', 'services.id')
                ->where('services.status', '!=', 'inactive')
                ->orderBy('lab_tests.name')
                ->select('lab_tests.id', 'lab_tests.name', 'lab_tests.units', 'lab_tests.code')
                ->get(),
            'labDepartments' => $labDepartments,
            'hospitalLabMode' => \App\Models\Setting::where('key', 'hospital_lab_mode')->value('value') === 'true',
        ];
    }

    /**
     * Generate a unique Test ID based on Category.
     */
    private function generateTestCode(string $category): string
    {
        $prefixes = [
            'Hematology' => '10', 'Coagulation' => '11',
            'Chemistry' => '20', 'Biochemistry' => '20',
            'Immunoassay' => '21', 'Hormones' => '21',
            'Clinical' => '22', 'Urinalysis' => '22',
            'Bacteriology' => '30', 'Microbiology' => '30',
            'Parasitology' => '32', 'Serology' => '34',
            'PCR' => '40', 'Histopathology' => '50',
            'Blood Bank' => '60', 'Other' => '90'
        ];

        $prefix = '90';
        foreach ($prefixes as $key => $val) {
            if (str_contains($category, $key) || str_contains($key, $category)) {
                $prefix = $val;
                break;
            }
        }

        $lastTest = LabTest::where('code', 'like', $prefix . '%')
            ->whereRaw('LENGTH(code) = 4')
            ->orderBy('code', 'desc')
            ->first();

        if (!$lastTest) return $prefix . '01';

        $sequence = intval(substr($lastTest->code, 2));
        $nextSeq = str_pad($sequence + 1, 2, '0', STR_PAD_LEFT);

        return $prefix . $nextSeq;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $serviceQuery = Service::where('department', 'Laboratory')
            ->where('status', '!=', 'inactive');

        if ($request->input('search')) {
            $serviceQuery->where(function($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('code', 'like', "%{$request->search}%");
            });
        }

        $labTestsByService = $serviceQuery->orderBy('category')
            ->with('labTest')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/TestCatalogue/Index', [
            'labTests' => $labTestsByService,
            'filters' => $request->only(['search']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        if (Auth::user() && Auth::user()->role === 'lab') {
            abort(403, 'Unauthorized');
        }

        return Inertia::render('Admin/TestCatalogue/Builder', $this->getLabFormData());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if (Auth::user() && Auth::user()->role === 'lab') {
            abort(403, 'Unauthorized');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string',
            'lab_department_id' => 'nullable|exists:lab_departments,id',
            'specimen_type' => 'required|string',
            'tube_type' => 'nullable|string',
            'tube_color' => 'nullable|string',
            'units' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'is_panel' => 'nullable|boolean',
            'is_pregnancy_test' => 'boolean',
            'template_layout' => 'nullable|string',
            'panel_components' => 'nullable|array',
            'panel_components.*' => 'integer|exists:lab_tests,id',
            'result_type' => 'required|string|in:number,select,text',

            // Allow JSON/Array for options (Pos/Neg, etc.)
            'result_config' => 'nullable|array',

            'reference_ranges' => 'nullable|array',
            'reference_ranges.*.gender' => 'required|string',
            'reference_ranges.*.age_min' => 'required|numeric',
            'reference_ranges.*.age_max' => 'required|numeric',
            'reference_ranges.*.range_low' => 'nullable',
            'reference_ranges.*.range_high' => 'nullable',
            'reference_ranges.*.critical_low' => 'nullable',
            'reference_ranges.*.critical_high' => 'nullable',

            // Link to lab inventory items
            'linked_inventory' => 'nullable|array',
            'linked_inventory.*.inventory_item_id' => 'required|exists:lab_inventory_items,id',
            'linked_inventory.*.quantity_used' => 'required|numeric|min:0.1',
            'linked_inventory.*.unit_used' => 'required|string',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $isPanel = !empty($validated['is_panel']);
            $testCode = $this->generateTestCode($validated['category']);

            // 1. Create Service
            $service = Service::create([
                'name' => $validated['name'],
                'code' => $testCode,
                'department' => 'Laboratory',
                'category' => $validated['category'],
                'specimen_type' => $validated['specimen_type'],
                'units' => $isPanel ? null : ($validated['units'] ?? null),
                'price' => $validated['price'],
                'status' => 'active'
            ]);

            // 2. Create LabTest
            $labTest = LabTest::create([
                'service_id' => $service->id,
                'lab_department_id' => $validated['lab_department_id'] ?? null,
                'name' => $validated['name'],
                'code' => $testCode,
                'category' => $validated['category'],
                'specimen_type' => $validated['specimen_type'],
                'tube_type' => $validated['tube_type'] ?? null,
                'tube_color' => $validated['tube_color'] ?? null,
                'units' => $isPanel ? null : ($validated['units'] ?? null),
                'is_panel' => $isPanel,
                'is_pregnancy_test' => $validated['is_pregnancy_test'] ?? false,
                'template_layout' => $validated['template_layout'] ?? 'default',
                'result_type' => $validated['result_type'] ?? 'text',

                // Save Options Configuration (JSON)
                'result_config' => $validated['result_config'] ?? null,
            ]);

            // 3. Sync Panel Components
            if ($isPanel && !empty($validated['panel_components'])) {
                $labTest->tests()->sync($validated['panel_components']);
            }

            // 4. Create Reference Ranges
            if (!$isPanel && !empty($validated['reference_ranges'])) {
                $labTest->referenceRanges()->createMany($validated['reference_ranges']);
            }

            // 5. Sync Inventory Links
            if (!empty($validated['linked_inventory'])) {
                $syncData = [];
                foreach ($validated['linked_inventory'] as $link) {
                    $syncData[$link['inventory_item_id']] = [
                        'quantity_used' => $link['quantity_used'],
                        'unit_used' => $link['unit_used']
                    ];
                }
                $labTest->inventoryItems()->sync($syncData);
            }
        });

        return redirect()->route('test-catalogue.index')->with('success', 'Lab test created successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($test_catalogue): Response
    {
        $labTestDef = null;
        $service = null;

        if ($test_catalogue instanceof LabTest) {
            $labTestDef = $test_catalogue;
            $service = Service::find($labTestDef->service_id);
        } else {
            $service = Service::find($test_catalogue);
            if ($service) {
                $labTestDef = LabTest::where('service_id', $service->id)->first();
            } else {
                $labTestDef = LabTest::find($test_catalogue);
                if ($labTestDef) {
                    $service = Service::find($labTestDef->service_id);
                }
            }
        }

        if (!$labTestDef && !$service) abort(404, 'Test not found');

        // Merge Data for Frontend
        $mergedData = $service ? $service->toArray() : ($labTestDef ? $labTestDef->toArray() : []);

        if ($labTestDef) {
            $labTestDef->load(['tests', 'referenceRanges', 'inventoryItems']);

            $linkedInventory = $labTestDef->inventoryItems->map(function($item) {
                return [
                    'inventory_item_id' => $item->id,
                    'quantity_used' => clone $item->pivot->quantity_used,
                    'unit_used' => clone $item->pivot->unit_used,
                ];
            })->toArray();

            $mergedData = array_merge($mergedData, [
                'id' => $labTestDef->id,
                'name' => $labTestDef->name,
                'code' => $labTestDef->code,
                'category' => $labTestDef->category,
                'lab_department_id' => $labTestDef->lab_department_id,
                'tube_type' => $labTestDef->tube_type,
                'tube_color' => $labTestDef->tube_color,
                'is_panel' => (bool) $labTestDef->is_panel,
                'is_pregnancy_test' => (bool) $labTestDef->is_pregnancy_test,
                'template_layout' => $labTestDef->template_layout,
                'panel_components' => $labTestDef->tests->pluck('id')->toArray(),
                'reference_ranges' => $labTestDef->referenceRanges->toArray(),
                'linked_inventory' => $linkedInventory,
                'result_type' => $labTestDef->result_type,

                // Pass Options Config
                'result_config' => $labTestDef->result_config,
            ]);
        } else {
            $mergedData['is_panel'] = false;
            $mergedData['panel_components'] = [];
            $mergedData['reference_ranges'] = [];
            $mergedData['linked_inventory'] = [];
            $mergedData['result_type'] = 'text';
            $mergedData['result_config'] = null;
        }

        // Available Tests (excluding self to prevent circular dependency)
        $availableTests = LabTest::where('lab_tests.is_panel', false)
            ->where('lab_tests.id', '!=', $labTestDef->id ?? 0)
            ->join('services', 'lab_tests.service_id', '=', 'services.id')
            ->where('services.status', '!=', 'inactive')
            ->select('lab_tests.id', 'lab_tests.name', 'lab_tests.units', 'lab_tests.code')
            ->orderBy('lab_tests.name')
            ->get();

        return Inertia::render('Admin/TestCatalogue/Builder', array_merge($this->getLabFormData(), [
            'labTest' => $mergedData,
            'serviceId' => $service ? $service->id : null,
            'availableTests' => $availableTests
        ]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $test_catalogue)
    {
        $service = null;
        $labTest = null;

        if ($test_catalogue instanceof LabTest) {
            $labTest = $test_catalogue;
            $service = Service::find($labTest->service_id);
        } else {
            $service = Service::find($test_catalogue);
            if ($service) {
                $labTest = LabTest::where('service_id', $service->id)->first();
            }
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string',
            'lab_department_id' => 'nullable|exists:lab_departments,id',
            'specimen_type' => 'required|string',
            'tube_type' => 'nullable|string',
            'tube_color' => 'nullable|string',
            'units' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'is_panel' => 'nullable|boolean',
            'is_pregnancy_test' => 'boolean',
            'template_layout' => 'nullable|string',
            'panel_components' => 'nullable|array',
            'result_type' => 'required|string',

            // Allow JSON/Array
            'result_config' => 'nullable|array',

            'reference_ranges' => 'nullable|array',
            'reference_ranges.*.gender' => 'required|string',
            'reference_ranges.*.age_min' => 'required|numeric',
            'reference_ranges.*.age_max' => 'required|numeric',
            'reference_ranges.*.range_low' => 'nullable',
            'reference_ranges.*.range_high' => 'nullable',
            'reference_ranges.*.critical_low' => 'nullable',
            'reference_ranges.*.critical_high' => 'nullable',

            // Link to lab inventory items
            'linked_inventory' => 'nullable|array',
            'linked_inventory.*.inventory_item_id' => 'required|exists:lab_inventory_items,id',
            'linked_inventory.*.quantity_used' => 'required|numeric|min:0.1',
            'linked_inventory.*.unit_used' => 'required|string',
        ]);

        // Role Check
        if (Auth::user()->role === 'lab') {
            if ($labTest) {
                $labTest->referenceRanges()->delete();
                if (!empty($validated['reference_ranges'])) {
                    $labTest->referenceRanges()->createMany($validated['reference_ranges']);
                }
                return redirect()->route('test-catalogue.index')->with('success', 'Ranges updated.');
            }
            return back()->withErrors(['error' => 'Not found']);
        }

        DB::transaction(function () use ($validated, $service, $labTest) {
            $isPanel = !empty($validated['is_panel']);

            // 1. Update Service
            if ($service) {
                $service->update([
                    'name' => $validated['name'],
                    'category' => $validated['category'],
                    'specimen_type' => $validated['specimen_type'],
                    'units' => $isPanel ? null : ($validated['units'] ?? null),
                    'price' => $validated['price'],
                ]);
            }

            // 2. Update LabTest
            $labTestData = [
                'name' => $validated['name'],
                'category' => $validated['category'],
                'lab_department_id' => $validated['lab_department_id'] ?? null,
                'specimen_type' => $validated['specimen_type'],
                'tube_type' => $validated['tube_type'] ?? null,
                'tube_color' => $validated['tube_color'] ?? null,
                'units' => $isPanel ? null : ($validated['units'] ?? null),
                'is_panel' => $isPanel,
                'is_pregnancy_test' => $validated['is_pregnancy_test'] ?? false,
                'template_layout' => $validated['template_layout'] ?? 'default',
                'result_type' => $validated['result_type'] ?? 'text',

                // Save Options Config
                'result_config' => $validated['result_config'] ?? null,
            ];

            if ($labTest) {
                $labTest->update($labTestData);
            } else if ($service) {
                $labTest = LabTest::create(array_merge($labTestData, [
                    'service_id' => $service->id,
                    'code' => $service->code
                ]));
            }

            // 3. Sync
            if ($labTest) {
                if ($isPanel) {
                    $labTest->referenceRanges()->delete();
                    $labTest->tests()->sync($validated['panel_components'] ?? []);
                } else {
                    $labTest->tests()->detach();
                    $labTest->referenceRanges()->delete();
                    if (!empty($validated['reference_ranges'])) {
                        $labTest->referenceRanges()->createMany($validated['reference_ranges']);
                    }
                }

                // 4. Sync Inventory Links
                if (!empty($validated['linked_inventory'])) {
                    $syncData = [];
                    foreach ($validated['linked_inventory'] as $link) {
                        $syncData[$link['inventory_item_id']] = [
                            'quantity_used' => $link['quantity_used'],
                            'unit_used' => $link['unit_used']
                        ];
                    }
                    $labTest->inventoryItems()->sync($syncData);
                } else {
                    $labTest->inventoryItems()->detach();
                }
            }
        });

        return redirect()->route('test-catalogue.index')->with('success', 'Test updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($test_catalogue)
    {
        if (Auth::user()->role === 'lab') return back()->withErrors(['deletion_error' => 'Unauthorized']);

        $service = null;
        $labTest = null;

        if ($test_catalogue instanceof LabTest) {
            $labTest = $test_catalogue;
            $service = Service::find($labTest->service_id);
        } else {
            $service = Service::with('labTest')->find($test_catalogue);
            $labTest = $service ? $service->labTest : LabTest::where('service_id', $test_catalogue)->first();
        }

        if ($service) {
            if ($labTest) {
                $parentPanels = DB::table('lab_test_panel')
                    ->where('test_id', $labTest->id)
                    ->join('lab_tests', 'lab_test_panel.panel_id', '=', 'lab_tests.id')
                    ->pluck('lab_tests.name')->toArray();

                if (!empty($parentPanels)) {
                    $names = implode(', ', $parentPanels);
                    return back()->withErrors(['deletion_error' => "Cannot delete: Used in panel(s): {$names}."]);
                }
            }

            $hasOrders = DB::table('order_items')->where('service_id', $service->id)->exists();
            if ($hasOrders) {
                $service->update(['status' => 'inactive']);
                return redirect()->route('test-catalogue.index')->with('success', 'Test archived.');
            }

            DB::transaction(function() use ($service, $labTest) {
                if ($labTest) {
                    $labTest->referenceRanges()->delete();
                    $labTest->tests()->detach();
                    $labTest->delete();
                }
                $service->delete();
            });

            return redirect()->route('test-catalogue.index')->with('success', 'Test deleted.');
        }

        return back()->withErrors(['deletion_error' => 'Test not found.']);
    }
}
