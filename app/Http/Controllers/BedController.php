<?php

namespace App\Http\Controllers;

use App\Models\Bed;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BedController extends Controller
{
    /**
     * Display the bed management dashboard.
     */
    public function index(): Response
    {
        $beds = Bed::with(['currentAdmission.patient'])
            ->orderBy('ward')
            ->orderBy('bed_number')
            ->get();

        $stats = [
            'total_beds' => $beds->count(),
            'occupied' => $beds->where('status', 'Occupied')->count(),
            'maintenance' => $beds->where('status', 'Maintenance')->count(),
        ];

        return Inertia::render('IPD/Index', [
            'bedsByWard' => $beds->groupBy('ward'),
            'stats' => $stats
        ]);
    }

}
