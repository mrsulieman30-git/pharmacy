<?php

namespace App\Http\Controllers;

use App\Models\LabTest;
use App\Models\LabAnalyzerMapping;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LabSettingsController extends Controller
{
    /**
     * Display the Analyzer Mapping Interface.
     */
    public function index()
    {
        return Inertia::render('Lab/AnalyzerMapping', [
            'mappings' => LabAnalyzerMapping::with('test')->get(),
            'labTests' => LabTest::select('id', 'name', 'code', 'category')->get(),
        ]);
    }

    /**
     * Store a new mapping.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'analyzer_id' => 'nullable|string',
            'analyzer_code' => 'required|string',
            'lab_test_id' => 'required|exists:lab_tests,id',
            'notes' => 'nullable|string',
        ]);

        LabAnalyzerMapping::updateOrCreate(
            ['analyzer_id' => $validated['analyzer_id'], 'analyzer_code' => $validated['analyzer_code']],
            ['lab_test_id' => $validated['lab_test_id'], 'notes' => $validated['notes']]
        );

        return back()->with('success', 'Mapping saved successfully.');
    }

    /**
     * Delete a mapping.
     */
    public function destroy(LabAnalyzerMapping $mapping)
    {
        $mapping->delete();
        return back()->with('success', 'Mapping deleted.');
    }
}
