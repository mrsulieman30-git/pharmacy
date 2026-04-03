<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\LabDepartment;
use App\Models\Setting;
use Inertia\Inertia;

class LabDepartmentController extends Controller
{
    public function index()
    {
        $departments = LabDepartment::withCount('tests')->orderBy('name')->get();
        $hospitalLabMode = Setting::where('key', 'hospital_lab_mode')->value('value') === 'true';

        return Inertia::render('Admin/LabDepartments/Index', [
            'departments' => $departments,
            'hospitalLabMode' => $hospitalLabMode
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:lab_departments,name',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        LabDepartment::create($validated);

        return redirect()->back()->with('success', 'Lab Department created successfully.');
    }

    public function update(Request $request, LabDepartment $labDepartment)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:lab_departments,name,' . $labDepartment->id,
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $labDepartment->update($validated);

        return redirect()->back()->with('success', 'Lab Department updated successfully.');
    }

    public function destroy(LabDepartment $labDepartment)
    {
        // Don't delete if it has tests
        if ($labDepartment->tests()->exists()) {
            return redirect()->back()->with('error', 'Cannot delete department because it has linked lab tests.');
        }

        $labDepartment->delete();
        return redirect()->back()->with('success', 'Lab Department deleted successfully.');
    }

    public function toggleMode(Request $request)
    {
        $request->validate(['hospital_lab_mode' => 'required|boolean']);
        
        Setting::updateOrCreate(
            ['key' => 'hospital_lab_mode'],
            ['value' => $request->hospital_lab_mode ? 'true' : 'false']
        );

        return redirect()->back()->with('success', 'Hospital Lab Mode updated successfully.');
    }
}
