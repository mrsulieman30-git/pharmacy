<?php

namespace App\Http\Controllers;

use App\Models\EmergencyVisit;
use App\Models\Patient;
use App\Models\Service;
use App\Models\Bill;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class EmergencyTriageController extends Controller
{
    /**
     * Display a listing of emergency registrations.
     */
    public function index()
    {
        $visits = EmergencyVisit::with(['patient', 'doctor', 'bill'])
            ->latest('arrival_time')
            ->paginate(15);

        return Inertia::render('Emergency/Triage/Index', [
            'visits' => $visits,
            'doctors' => User::where('role', 'Doctor')->get(['id', 'name']),
        ]);
    }

    /**
     * Store a newly created emergency registration.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'date_of_birth' => 'required|date',
            'gender' => 'required|in:Male,Female,Other',
            'primary_phone' => 'required|string',
            'chief_complaint' => 'required|string',
            'triage_level' => 'required|in:1,2,3,4,5',
            'assigned_doctor_id' => 'nullable|exists:users,id',
            // Basic Vitals
            'bp_systolic' => 'nullable|numeric',
            'bp_diastolic' => 'nullable|numeric',
            'heart_rate' => 'nullable|numeric',
            'temperature' => 'nullable|numeric',
            'spo2' => 'nullable|numeric',
        ]);

        DB::transaction(function () use ($validated) {
            // 1. Unified Patient Check/Create
            $lastPatient = Patient::where('uhid', 'like', 'ER-%')->orderBy('id', 'desc')->first();
            $nextNumber = 1;
            if ($lastPatient) {
                $lastNumber = (int) str_replace('ER-', '', $lastPatient->uhid);
                $nextNumber = $lastNumber + 1;
            }
            $erUhid = 'ER-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);

            $patient = Patient::firstOrCreate(
                ['primary_phone' => $validated['primary_phone']],
                [
                    'first_name' => $validated['first_name'],
                    'last_name' => $validated['last_name'],
                    'date_of_birth' => $validated['date_of_birth'],
                    'gender' => $validated['gender'],
                    'primary_phone_country_code' => '+249',
                    'uhid' => $erUhid,
                    'created_by_user_id' => Auth::id()
                ]
            );

            // 2. Generate Initial Consultation Bill
            $erService = Service::firstOrCreate(
                ['name' => 'Emergency Consultation'],
                ['price' => 50.00, 'department' => 'Emergency', 'code' => 'ER001']
            );

            $bill = Bill::create([
                'patient_id' => $patient->id,
                'status' => 'Unpaid',
                'total_amount' => $erService->price,
                'created_by_user_id' => Auth::id()
            ]);

            $bill->items()->create([
                'service_id' => $erService->id,
                'quantity' => 1,
                'unit_price' => $erService->price,
                'amount' => $erService->price,
                'total_price' => $erService->price,
            ]);

            // 3. Create Visit Record
            EmergencyVisit::create([
                'patient_id' => $patient->id,
                'bill_id' => $bill->id,
                'arrival_time' => now(),
                'chief_complaint' => $validated['chief_complaint'],
                'triage_level' => $validated['triage_level'],
                'assigned_doctor_id' => $validated['assigned_doctor_id'] ?? null,
                'bp_systolic' => $validated['bp_systolic'],
                'bp_diastolic' => $validated['bp_diastolic'],
                'heart_rate' => $validated['heart_rate'],
                'temperature' => $validated['temperature'],
                'spo2' => $validated['spo2'],
                'status' => 'Waiting',
                'registered_by_user_id' => Auth::id(),
            ]);
        });

        return redirect()->back()->with('success', 'Emergency patient registered successfully.');
    }

    /**
     * Update the registration info.
     */
    public function update(Request $request, $id)
    {
        $visit = EmergencyVisit::findOrFail($id);
        
        $validated = $request->validate([
            'chief_complaint' => 'required|string',
            'triage_level' => 'required|in:1,2,3,4,5',
            'assigned_doctor_id' => 'nullable|exists:users,id',
            'status' => 'required|in:Triage,Waiting,In-Treatment,Observation,Discharged,Admitted',
        ]);

        $visit->update($validated);

        return redirect()->back()->with('success', 'Registration updated successfully.');
    }

    /**
     * Remove the registration.
     */
    public function destroy($id)
    {
        $visit = EmergencyVisit::findOrFail($id);
        
        // Logical check: Don't delete if already in treatment or has bills paid?
        // For now, simple delete or cancel.
        $visit->delete();

        return redirect()->back()->with('success', 'Registration removed.');
    }
}
