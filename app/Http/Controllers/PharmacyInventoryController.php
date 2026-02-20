<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PharmacyInventoryController extends Controller
{
    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('Pharmacy/Inventory/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'service_id' => 'nullable|exists:services,id',
            'name' => 'required_without:service_id|string|max:255',
            'brand' => 'nullable|string|max:255',
            // REMOVED 'unique:inventory_items,sku'
            'sku' => 'nullable|string|max:100',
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

        // ... rest of the logic remains exactly the same ...

        // Smart Logic: Link or Create Service
        if (empty($validated['service_id'])) {
            $existingService = \App\Models\Service::where('name', $validated['name'])
                ->where('department', 'Pharmacy')
                ->first();

            if ($existingService) {
                $validated['service_id'] = $existingService->id;
                // Sync name to ensure consistency
                $validated['name'] = $existingService->name;
            } else {
                $newService = \App\Models\Service::create([
                    'name' => $validated['name'],
                    'code' => $validated['sku'] ?? 'RX-'.strtoupper(uniqid()),
                    'department' => 'Pharmacy',
                    'price' => $validated['unit_cost'] * 1.5,
                    'cost' => $validated['unit_cost'],
                    'units' => $validated['unit'],
                    'status' => 'Active',
                    'formulary_status' => 'Formulary'
                ]);
                $validated['service_id'] = $newService->id;
            }
        } else {
            $service = \App\Models\Service::find($validated['service_id']);
            $validated['name'] = $service->name;
        }

        if (empty($validated['sku'])) {
            $validated['sku'] = 'RX-' . strtoupper(uniqid());
        }

        \App\Models\InventoryItem::create($validated);

        return redirect()->route('pharmacy.index')->with('success', 'Stock added successfully.');
    }

    public function edit($id): Response
    {
        $item = InventoryItem::findOrFail($id);
        return Inertia::render('Pharmacy/Inventory/Edit', ['item' => $item]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $item = \App\Models\InventoryItem::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'brand' => 'nullable|string|max:255',
            // REMOVED 'unique' check here too
            'sku' => 'required|string|max:100',
            'batch_number' => 'required|string',
            'expiry_date' => 'required|date',
            'item_type' => 'required|string',
            'unit' => 'required|string',
            'quantity_in_stock' => 'required|integer|min:0',
            'reorder_level' => 'required|integer|min:0',
            'unit_cost' => 'required|numeric',
            'description' => 'nullable|string',
        ]);

        $item->update($validated);

        return redirect()->route('pharmacy.index')->with('success', 'Inventory updated successfully.');
    }

    public function destroy($id)
    {
        $item = InventoryItem::findOrFail($id);
        $item->delete();

        return redirect()->route('pharmacy.index')->with('success', 'Item removed from inventory.');
    }
}
