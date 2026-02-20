<?php

namespace App\Http\Controllers;

use App\Models\Template;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\DB;

class TemplateController extends Controller
{
    /**
     * Display a listing of the templates.
     */
    public function index(Request $request): Response
    {
        $query = Template::query();

        if ($request->input('search')) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        return Inertia::render('Admin/Templates/Index', [
            'templates' => $query->latest()->paginate(10)->withQueryString(),
            'filters' => $request->only(['search']),
        ]);
    }

    /**
     * Show the form for creating a new template.
     */
    public function create(): Response
    {
        return Inertia::render('Admin/Templates/Create'); // Or Builder.vue if you reused it
    }

    /**
     * Store a newly created template in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:templates',
            'type' => 'required|string',
            'is_active' => 'boolean',
            'fields' => 'nullable|array', // JSON structure passed as array
        ]);

        DB::transaction(function () use ($validated) {
            // FIX: Save 'fields' directly as an attribute, not a relationship
            Template::create([
                'name' => $validated['name'],
                'type' => $validated['type'],
                'is_active' => $validated['is_active'] ?? true,
                'fields' => $validated['fields'] ?? [], // Laravel casts this to JSON automatically
            ]);
        });

        return redirect()->route('templates.index')->with('success', 'Template created successfully.');
    }

    /**
     * Show the form for editing the specified template.
     */
    public function edit(Template $template): Response
    {
        return Inertia::render('Admin/Templates/Edit', [
            'template' => $template
        ]);
    }

    /**
     * Update the specified template in storage.
     */
    public function update(Request $request, Template $template)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:templates,name,' . $template->id,
            'type' => 'required|string',
            'is_active' => 'boolean',
            'fields' => 'nullable|array',
        ]);

        $template->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'is_active' => $validated['is_active'],
            'fields' => $validated['fields'] ?? [], // Update JSON column
        ]);

        return redirect()->route('templates.index')->with('success', 'Template updated successfully.');
    }

    /**
     * Remove the specified template from storage.
     */
    public function destroy(Template $template)
    {
        $template->delete();
        return redirect()->route('templates.index')->with('success', 'Template deleted successfully.');
    }
}