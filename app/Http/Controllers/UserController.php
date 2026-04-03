<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Clinic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Display a listing of users.
     */
    public function index(Request $request): Response
    {
        $query = User::query();

        // 1. Search Logic
        if ($q = $request->get('q')) {
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('role', 'like', "%{$q}%")
                        ->orWhere('speciality', 'like', "%{$q}%");
            });
        }

        // 2. Filter by Role
        if ($role = $request->get('role')) {
            $query->where('role', $role);
        }

        // 3. Sorting & Pagination
        // Using 12 items per page fits the grid layout (3x4 or 4x3) perfectly
        $users = $query->orderBy('created_at', 'desc')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Users/Index', [ // CORRECTED PATH
            'users' => $users,
            'filters' => $request->only(['q', 'role']),
        ]);
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(): Response
    {
        $labDepartments = \App\Models\LabDepartment::where('is_active', true)->orderBy('name')->pluck('name');
        $hospitalLabMode = \App\Models\Setting::where('key', 'hospital_lab_mode')->value('value') === 'true';

        return Inertia::render('Users/Create', [
            'labDepartments' => $labDepartments,
            'hospitalLabMode' => $hospitalLabMode
        ]); 
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:' . User::class,
            'role' => ['required', Rule::in(['admin', 'clinician', 'doctor', 'clerk', 'lab', 'pharmacy', 'radiology', 'patient', 'nurse', 'ot_manager'])],

            // Medical Details
            'speciality' => 'nullable|string|max:255',
            'consultation_fee' => 'nullable|numeric|min:0',
            'bio' => 'nullable|string',
            'qualifications' => 'nullable|string',
            'experience_years' => 'nullable|numeric|min:0',

            // Security
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'photo' => 'nullable|image|max:2048', // 2MB Max

            // HR Fields
            'employment_type' => 'nullable|string',
            'compensation_type' => 'nullable|string',
            'fixed_salary' => 'nullable|numeric',
            'commission_percentage' => 'nullable|numeric|min:0|max:100',
            'shift_rate' => 'nullable|numeric',
            'salary_due_day' => 'nullable|integer|min:1|max:31',
        ]);

        // Handle Photo Upload
        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('user_photos', 'public');
        }

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'speciality' => $validated['speciality'] ?? null,
            'consultation_fee' => $validated['consultation_fee'] ?? 0,
            'bio' => $validated['bio'] ?? null,
            'qualifications' => $validated['qualifications'] ?? null,
            'experience_years' => $validated['experience_years'] ?? null,
            'password' => Hash::make($validated['password']),
            'photo_path' => $photoPath,

            // HR Data Defaults
            'employment_type' => $validated['employment_type'] ?? 'Full-time',
            'compensation_type' => $validated['compensation_type'] ?? 'Salary',
            'fixed_salary' => $validated['fixed_salary'] ?? 0,
            'commission_percentage' => $validated['commission_percentage'] ?? 0,
            'shift_rate' => $validated['shift_rate'] ?? 0,
            'salary_due_day' => $validated['salary_due_day'] ?? 1,
        ]);

        return redirect()->route('users.index')->with('success', 'User created successfully.');
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(User $user): Response
    {
        $user->load('clinics');

        $labDepartments = \App\Models\LabDepartment::where('is_active', true)->orderBy('name')->pluck('name');
        $hospitalLabMode = \App\Models\Setting::where('key', 'hospital_lab_mode')->value('value') === 'true';

        return Inertia::render('Users/Edit', [ // CORRECTED PATH
            'user' => $user,
            'clinics' => Clinic::all(), // Fetch all clinics for assignment
            'labDepartments' => $labDepartments,
            'hospitalLabMode' => $hospitalLabMode
        ]);
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'role' => ['required', Rule::in(['admin', 'clinician', 'doctor', 'clerk', 'lab', 'pharmacy', 'radiology', 'patient', 'nurse', 'ot_manager'])],

            'speciality' => 'nullable|string|max:255',
            'consultation_fee' => 'nullable|numeric|min:0',
            'bio' => 'nullable|string',
            'qualifications' => 'nullable|string',
            'experience_years' => 'nullable|numeric|min:0',
            'ai_summary' => 'nullable|string',

            // Password is optional on update
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
            'photo' => 'nullable|image|max:2048',

            // HR Fields
            'employment_type' => 'nullable|string',
            'compensation_type' => 'nullable|string',
            'fixed_salary' => 'nullable|numeric',
            'commission_percentage' => 'nullable|numeric|min:0|max:100',
            'shift_rate' => 'nullable|numeric',
            'salary_due_day' => 'nullable|integer|min:1|max:31',
            'assigned_clinics' => 'nullable|array'
        ]);

        // Handle Photo Update
        if ($request->hasFile('photo')) {
            // Delete old photo if exists to save space
            if ($user->photo_path) {
                Storage::disk('public')->delete($user->photo_path);
            }
            $user->photo_path = $request->file('photo')->store('user_photos', 'public');
        }

        // Update fields
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->role = $validated['role'];
        $user->speciality = $validated['speciality'] ?? null;
        $user->consultation_fee = $validated['consultation_fee'] ?? 0;
        $user->bio = $validated['bio'] ?? null;
        $user->qualifications = $validated['qualifications'] ?? null;
        $user->experience_years = $validated['experience_years'] ?? null;
        if (array_key_exists('ai_summary', $validated)) {
            $user->ai_summary = $validated['ai_summary'];
        }

        $user->employment_type = $validated['employment_type'] ?? 'Full-time';
        $user->compensation_type = $validated['compensation_type'] ?? 'Salary';
        $user->fixed_salary = $validated['fixed_salary'] ?? 0;
        $user->commission_percentage = $validated['commission_percentage'] ?? 0;
        $user->shift_rate = $validated['shift_rate'] ?? 0;
        $user->salary_due_day = $validated['salary_due_day'] ?? 1;

        // Update Password ONLY if user typed something new
        if ($request->filled('password')) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        // Clinic Assignment
        if (isset($validated['assigned_clinics'])) {
            $user->clinics()->sync($validated['assigned_clinics']);
        }

        return redirect()->route('users.index')->with('success', 'User updated successfully.');
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(User $user)
    {
        // 1. Safety Check: Prevent Self-Deletion
        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        // 2. Safety Check: Prevent deleting the last Admin
        if ($user->role === 'admin' && User::where('role', 'admin')->count() === 1) {
            return back()->with('error', 'Cannot delete the last administrator.');
        }

        try {
            // 3. Clean up storage
            if ($user->photo_path) {
                Storage::disk('public')->delete($user->photo_path);
            }

            // 4. Delete
            $user->delete();

            return redirect()->route('users.index')->with('success', 'User account deleted.');
        } catch (\Exception $e) {
            return back()->with('error', 'Cannot delete user. They may have active records (appointments, prescriptions) linked to them.');
        }
    }

    /**
     * Display user details (Optional View).
     */
    public function show(User $user): Response
    {
        return Inertia::render('Users/Show', [ // CORRECTED PATH
            'user' => $user
        ]);
    }

    /**
     * Auto-generate an AI profile summary for the assigned doctor.
     */
    public function generateAiSummary(User $user, \App\Services\AiAssistant $ai)
    {
        try {
            $summary = $ai->generateDoctorSummary($user);
            $user->update(['ai_summary' => $summary]);
            return response()->json(['ai_summary' => $summary, 'success' => true]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
