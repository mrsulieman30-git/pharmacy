<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FormularyController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        return Inertia::render('Admin/Formulary/Index', [
            'medications' => Service::where('department', 'Pharmacy')->latest()->paginate(10),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Service $service): Response
    {
        return Inertia::render('Admin/Formulary/Edit', [
            'medication' => $service,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Service $service)
    {
        $validated = $request->validate([
            'formulary_status' => 'required|string|in:Formulary,Non-Formulary,Restricted',
            'is_controlled_substance' => 'required|boolean',
        ]);

        $service->update($validated);

        return redirect()->route('formulary.index')->with('success', 'Formulary status updated successfully.');
    }
    public function create(): Response
    {
        return Inertia::render('Admin/Formulary/Create');
    }

    /**
     * Store the new medication definition.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:services,name',
            'code' => 'nullable|string|max:50',
            'price' => 'required|numeric|min:0', // Selling Price
            'units' => 'required|string', // e.g. Tablet, Bottle
            'formulary_status' => 'required|string|in:Formulary,Non-Formulary,Restricted',
            'is_controlled_substance' => 'boolean',
        ]);

        $validated['department'] = 'Pharmacy';
        $validated['status'] = 'Active';
        $validated['cost'] = 0; // Cost is determined by inventory batches later

        if (empty($validated['code'])) {
            $validated['code'] = 'DRUG-' . strtoupper(uniqid());
        }

        \App\Models\Service::create($validated);

        return redirect()->route('formulary.index')->with('success', 'Medication added to Master Formulary.');
    }
}
