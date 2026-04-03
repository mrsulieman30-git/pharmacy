<?php
// File purpose: Manages IPD Bed Board and Housekeeping statuses | Agent role: ipd_domain_expert | Date: 2026-02-21 | Changelog: // changes: added updateStatus method for housekeeping workflows

namespace App\Http\Controllers;

use App\Models\Bed;
use App\Models\Admission;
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
        $beds = Bed::with(['currentAdmission.patient', 'wardRelation'])
            ->leftJoin('wards', 'beds.ward_id', '=', 'wards.id')
            ->select('beds.*')
            ->orderBy('wards.name')
            ->orderBy('beds.bed_number')
            ->get();

        $stats = [
            'total_beds' => $beds->count(),
            'occupied' => $beds->where('status', 'Occupied')->count(),
            'cleaning' => $beds->where('status', 'Cleaning')->count(),
            'maintenance' => $beds->where('status', 'Maintenance')->count(),
        ];

        $pendingAdmissions = Admission::with(['patient', 'admittingDoctor'])
            ->where('status', 'Requested')
            ->orderBy('created_at', 'asc')
            ->get();

        return Inertia::render('IPD/Index', [
            'bedsByWard' => $beds->groupBy('ward'),
            'stats' => $stats,
            'pendingAdmissions' => $pendingAdmissions
        ]);
    }

    /**
     * Update the status of a bed (e.g. from Cleaning to Available)
     */
    public function updateStatus(Request $request, Bed $bed)
    {
        $request->validate([
            'status' => 'required|in:Available,Cleaning,Maintenance,Occupied'
        ]);

        $bed->update(['status' => $request->status]);

        return back()->with('success', "Bed marked as {$request->status}.");
    }
}
