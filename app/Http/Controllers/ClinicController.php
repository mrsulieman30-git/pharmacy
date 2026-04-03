<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ClinicController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Admin View (Paginated Table)
        if (strtolower(auth()->user()->role) === 'admin') {
            $clinics = Clinic::with('users')
                ->when($request->search, fn($q) => $q->where('name', 'like', "%{$request->search}%"))
                ->latest()
                ->paginate(15);
            return Inertia::render('Admin/Clinics/Index', [
                'clinics' => $clinics,
                'users' => User::all(['id', 'name', 'role'])
            ]);
        }

        // Doctor View (Professional Cards)
        $clinics = Clinic::active()->withCount('users')->latest()->get();
        return Inertia::render('Clinics/DoctorIndex', [
            'clinics' => $clinics
        ]);
    }

    /**
     * Display the specified resource (Reframed for Doctors/Admin).
     */
    public function show(Clinic $clinic)
    {
        $clinic->load('users');
        
        // Non-Revenue Analytics for Doctor/Admin Profile View
        $analytics = [
            'total_patients' => \App\Models\Appointment::where('clinic_id', $clinic->id)->count(),
            'monthly_trend' => \App\Models\Appointment::where('clinic_id', $clinic->id)
                ->where('created_at', '>=', now()->subMonths(6))
                ->selectRaw("COUNT(*) as count, DATE_FORMAT(created_at, '%b') as month")
                ->groupBy('month')
                ->get(),
            'avg_wait_time' => 24, // Placeholder for logic
        ];

        // If Admin, use the standard management view
        if (strtolower(auth()->user()->role) === 'admin') {
            $users = User::whereIn('role', ['Doctor', 'Nurse', 'Reception'])->get(['id', 'name', 'role']);
            return Inertia::render('Admin/Clinics/Show', [
                'clinic' => $clinic,
                'users' => $users
            ]);
        }

        // If Doctor, use the Professional Profile view
        return Inertia::render('Clinics/ClinicProfile', [
            'clinic' => $clinic,
            'analytics' => $analytics
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'department' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            'assigned_users' => 'array'
        ]);

        if (!isset($validated['is_active'])) {
            $validated['is_active'] = true;
        }

        $clinic = Clinic::create($validated);

        if (!empty($validated['assigned_users'])) {
            $clinic->users()->sync($validated['assigned_users']);
        }

        return redirect()->back()->with('success', 'Clinic created successfully.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Clinic $clinic)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'department' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'assigned_users' => 'array'
        ]);

        $clinic->update($validated);

        if (isset($validated['assigned_users'])) {
            $clinic->users()->sync($validated['assigned_users']);
        }

        return redirect()->back()->with('success', 'Clinic updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Clinic $clinic)
    {
        $clinic->delete();
        return redirect()->back()->with('success', 'Clinic deleted successfully.');
    }
}
