<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function index(Request $request): Response
    {
        $user = Auth::user();
        $query = Inventory::query();

        // 1. Role-Based Access Control / Filtering
        if ($user->role === 'pharmacy') {
            $query->where('category', 'Pharmacy');
        } elseif ($user->role === 'lab' || $user->role === 'technician') {
            $query->where('category', 'Laboratory');
        }

        // 2. Manual Filtering (for Admins or cross-department views if allowed)
        if ($request->has('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        // 3. Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%")
                  ->orWhere('supplier', 'like', "%{$search}%");
            });
        }

        return Inertia::render('Inventory/Index', [
            'items' => $query->latest()->paginate(10)->withQueryString(),
            'userRole' => $user->role, // Pass role to frontend for UI logic
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Inventory/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'service_id' => 'nullable|exists:services,id', // <--- THE KEY LINK
            'name' => 'required_without:service_id|string|max:255', // Manual name only if not linked
            'brand' => 'nullable|string|max:255',
            'sku' => 'nullable|string|max:100', // removed unique constraint for flexibility or keep if strict
            'batch_number' => 'required|string|max:100',
            'expiry_date' => 'required|date|after:today',
            'category' => 'required|string',
            'item_type' => 'required|string',
            'unit' => 'required|string',
            'quantity_in_stock' => 'required|integer|min:0',
            'reorder_level' => 'required|integer|min:0',
            'unit_cost' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'supplier' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        // If linked to a Service, overwrite 'name' with Service Name for consistency
        if (!empty($validated['service_id'])) {
            $service = \App\Models\Service::find($validated['service_id']);
            $validated['name'] = $service->name;

            // Optional: Auto-update Service price based on new stock cost?
            // $service->update(['price' => $validated['unit_cost'] * 1.5]); // e.g. 50% markup
        }

        // Auto SKU
        if (empty($validated['sku'])) {
            $validated['sku'] = 'RX-' . strtoupper(uniqid());
        }

        Inventory::create($validated);

        return redirect()->route('pharmacy.index')->with('success', 'Stock added successfully.');
    }

    public function edit(Inventory $inventory): Response
    {
        return Inertia::render('Inventory/Edit', [
            'item' => $inventory,
        ]);
    }

    public function update(Request $request, Inventory $inventory)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:inventory,name,' . $inventory->id,
            'sku' => 'nullable|string|max:100|unique:inventory,sku,' . $inventory->id,
            'brand' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'category' => 'required|string|in:Pharmacy,Laboratory,General',
            'sub_category' => 'nullable|string',
            'supplier' => 'nullable|string',
            'location' => 'nullable|string|max:255',
            'quantity' => 'required|integer|min:0',
            'unit' => 'required|string',
            'unit_cost' => 'required|numeric|min:0',
            'currency' => 'required|string|in:USD,EUR,SOS,KES',
            'reorder_level' => 'required|integer|min:0',
            'photo' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('photo')) {
            // Delete old photo if exists
            if ($inventory->image_path) {
                Storage::disk('public')->delete($inventory->image_path);
            }
            $validated['image_path'] = $request->file('photo')->store('inventory_photos', 'public');
        }

        $inventory->update($validated);

        return redirect()->route('inventory.index')->with('success', 'Item updated successfully.');
    }

    public function destroy(Inventory $inventory)
    {
        if ($inventory->image_path) {
            Storage::disk('public')->delete($inventory->image_path);
        }
        $inventory->delete();
        return redirect()->route('inventory.index')->with('success', 'Item deleted.');
    }
}
