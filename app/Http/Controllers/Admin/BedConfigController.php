<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bed;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BedConfigController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $wards = \App\Models\Ward::withCount('beds')->get();
        // Use ward Relation and map to the format expected by the frontend
        $beds = Bed::with('wardRelation')->get()->map(function($bed) {
            $bed->ward = $bed->wardRelation ? $bed->wardRelation->name : 'Unknown Ward';
            return $bed;
        })->sortBy('ward')->sortBy('bed_number')->values();
        
        return Inertia::render('Admin/IPD/Beds', [
            'beds' => $beds,
            'wards' => $wards
        ]);
    }

    public function storeWard(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:wards',
            'description' => 'nullable|string',
            'location' => 'nullable|string'
        ]);
        
        \App\Models\Ward::create($validated);
        
        return redirect()->back()->with('success', 'Ward created successfully.');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'ward_id' => 'required|exists:wards,id',
            'status' => 'required|in:Available,Occupied,Cleaning,Maintenance'
        ]);

        $ward = \App\Models\Ward::findOrFail($validated['ward_id']);
        
        // Autogenerate Bed Number based on Ward's last bed
        $lastBed = Bed::where('ward_id', $ward->id)->orderBy('id', 'desc')->first();
        $nextNum = $lastBed ? ((int) preg_replace('/[^0-9]/', '', $lastBed->bed_number) + 1) : 1;
        $prefix = strtoupper(substr($ward->name, 0, 3));
        $validated['bed_number'] = $prefix . '-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);

        Bed::create($validated);

        return redirect()->back()->with('success', 'Bed created successfully.');
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'ward_id' => 'required|exists:wards,id',
            'bed_number' => 'required|string|max:50',
            'status' => 'required|in:Available,Occupied,Cleaning,Maintenance'
        ]);

        $bed = Bed::findOrFail($id);
        $bed->update($validated);

        return redirect()->back()->with('success', 'Bed updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $bed = Bed::findOrFail($id);
        if ($bed->status === 'Occupied') {
            return redirect()->back()->withErrors(['error' => 'Cannot delete an occupied bed.']);
        }
        $bed->delete();
        return redirect()->back()->with('success', 'Bed deleted successfully.');
    }
}
