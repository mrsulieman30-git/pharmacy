<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SystemTemplate;
use Inertia\Inertia;

class SystemTemplateController extends Controller
{
    /**
     * View the Admin Template Manager.
     */
    public function index()
    {
        $templates = SystemTemplate::orderBy('category')->orderBy('title')->get();
        return Inertia::render('Admin/SystemTemplates/Index', [
            'templates' => $templates
        ]);
    }

    /**
     * Store a newly created template.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'category' => 'nullable|string|max:255',
            'department_id' => 'nullable|exists:wards,id',
            'shortcut' => 'nullable|string|max:50',
            'is_active' => 'boolean',
        ]);

        SystemTemplate::create($validated);

        return redirect()->back()->with('success', 'Template created successfully.');
    }

    /**
     * Update the specified template.
     */
    public function update(Request $request, SystemTemplate $systemTemplate)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'category' => 'nullable|string|max:255',
            'department_id' => 'nullable|exists:wards,id',
            'shortcut' => 'nullable|string|max:50',
            'is_active' => 'boolean',
        ]);

        $systemTemplate->update($validated);

        return redirect()->back()->with('success', 'Template updated successfully.');
    }

    /**
     * Remove the specified template.
     */
    public function destroy(SystemTemplate $systemTemplate)
    {
        $systemTemplate->delete();

        return redirect()->back()->with('success', 'Template deleted successfully.');
    }

    /**
     * API: Fetch templates based on context/category.
     */
    public function apiIndex(Request $request)
    {
        $query = SystemTemplate::where('is_active', true);

        if ($request->has('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        if ($request->has('search')) {
            $searchTerm = '%' . $request->search . '%';
            $query->where(function($q) use ($searchTerm) {
                $q->where('title', 'like', $searchTerm)
                  ->orWhere('content', 'like', $searchTerm)
                  ->orWhere('shortcut', 'like', $searchTerm);
            });
        }

        return response()->json([
            'templates' => $query->orderBy('title')->take(50)->get()
        ]);
    }
}
