<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Schema;

class ServiceController extends Controller
{
    /**
     * Display a listing of the resource (Admin View).
     */
    public function index()
    {
        return Inertia::render('Admin/Services/Index', [
            'services' => Service::latest()->paginate(10)
        ]);
    }

    /**
     * API Search for CPOE / Consultation Page.
     * Updated to handle 'type' parameter and limit results for performance.
     */
    public function searchApi(Request $request)
    {
        // OPTIMIZATION: Select only necessary columns. Guard against missing columns on older DBs.
        $select = ['id', 'name', 'code', 'price', 'department', 'category', 'is_controlled_substance'];
        if (Schema::hasColumn('services', 'drug_info')) $select[] = 'drug_info';
        if (Schema::hasColumn('services', 'image_path')) $select[] = 'image_path';
        if (Schema::hasColumn('services', 'diseases_treated')) $select[] = 'diseases_treated';

        $query = Service::query()->select($select);

        // Some installations use `status`, others use `is_active`.
        if (Schema::hasColumn('services', 'status')) {
            $query->where('status', 'Active');
        } elseif (Schema::hasColumn('services', 'is_active')) {
            $query->where('is_active', 1);
        }

        // 1. Search Term (Name, Code, or Disease Treated)
        if ($request->filled('q')) {
            $term = $request->q;
            $query->where(function($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('code', 'like', "%{$term}%")
                  ->orWhere('diseases_treated', 'like', "%{$term}%");
            });
        }

        // 2. Strict Category/Type Filtering
        // Frontend sends 'type', but we also check 'category' for backward compatibility.
        $filter = $request->get('type') ?? $request->get('category');

        if ($filter) {
            if ($filter === 'Laboratory') {
                $query->where(function($q) {
                    $q->where('department', 'Laboratory')
                      ->orWhere('department', 'Lab')
                      ->orWhere('category', 'Laboratory');
                });
            } elseif ($filter === 'Pharmacy') {
                $query->where(function($q) {
                    $q->where('department', 'Pharmacy')
                      ->orWhere('category', 'Pharmacy')
                      ->orWhere('category', 'Drug')
                      ->orWhere('category', 'Medicine');
                });
            } else {
                // General Services (exclude Lab/Pharmacy)
                $query->whereNotIn('department', ['Laboratory', 'Lab', 'Pharmacy'])
                      ->whereNotIn('category', ['Pharmacy', 'Drug', 'Medicine']);
            }
        }

        // OPTIMIZATION: Limit to 20 results to fix "Slow Search"
        return response()->json($query->limit(20)->get());
    }

    /**
     * Store a new service.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|unique:services,code',
            'price' => 'required|numeric|min:0',
            'department' => 'required|string',
            'category' => 'nullable|string',
            'status' => 'boolean'
        ]);

        Service::create($validated);

        return redirect()->back()->with('success', 'Service created successfully.');
    }

    /**
     * Update the specified service.
     */
    public function update(Request $request, Service $service)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|unique:services,code,' . $service->id,
            'price' => 'required|numeric|min:0',
            'department' => 'required|string',
            'category' => 'nullable|string',
            'status' => 'boolean'
        ]);

        $service->update($validated);

        return redirect()->back()->with('success', 'Service updated successfully.');
    }

    /**
     * Remove the specified service.
     */
    public function destroy(Service $service)
    {
        $service->delete();
        return redirect()->back()->with('success', 'Service deleted.');
    }
}
