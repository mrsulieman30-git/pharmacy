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
    public function index()
    {
        $user = auth()->user();

        // Admins (and Super Admin via hasPermission) see all clinics; others see assigned clinics only
        if ($user && ($user->role === 'Admin' || $user->role === 'Super Admin' || $user->hasPermission('view_all_clinics'))) {
            $clinics = Clinic::with('users')->latest()->paginate(10);
        } else {
            $clinics = $user->clinics()->with('users')->latest()->paginate(10);
        }

        $users = User::all(['id', 'name', 'role']);

        return Inertia::render('Admin/Clinics/Index', [
            'clinics' => $clinics,
            'users' => $users
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(Clinic $clinic)
    {
        $clinic->load('users');
        $users = User::whereIn('role', ['Doctor', 'Nurse', 'Reception'])->get(['id', 'name', 'role']);

        return Inertia::render('Admin/Clinics/Show', [
            'clinic' => $clinic,
            'users' => $users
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
            'assigned_users' => 'array'
        ]);

        // Remove relational field before creating the clinic record
        $data = $validated;
        if (array_key_exists('assigned_users', $data)) {
            unset($data['assigned_users']);
        }

        $clinic = Clinic::create($data);

        // Sync assigned users via relationship (pivot table)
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
            'assigned_users' => 'array'
        ]);

        // Remove relational field before updating the clinic record
        $data = $validated;
        if (array_key_exists('assigned_users', $data)) {
            unset($data['assigned_users']);
        }

        $clinic->update($data);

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
