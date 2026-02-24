<?php

namespace App\Http\Controllers;

use App\Models\RadiologyTemplate;
use Illuminate\Http\Request;

class RadiologyTemplateController extends Controller
{
    public function index(Request $request)
    {
        $query = RadiologyTemplate::query();

        if ($request->has('modality')) {
            $query->where('modality', $request->modality);
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'modality' => 'nullable|string',
            'content' => 'nullable|string',
            'sections' => 'nullable|array'
        ]);

        $template = RadiologyTemplate::create($validated);
        return response()->json($template);
    }
}
