<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\Request;
use Inertia\Inertia;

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
        $query = Service::query()
            ->select('id', 'name', 'code', 'price', 'department', 'category', 'status')
            ->where('status', 1);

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

        // If 'all' is requested, we don't limit results (used for client-side search)
        if ($request->boolean('all')) {
            // OPTIMIZATION: Return with summed stock as 'stock' property to match frontend
            return response()->json($query->withSum('inventoryItems as stock', 'quantity_in_stock')->get());
        }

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
