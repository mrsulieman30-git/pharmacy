<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\InsuranceProvider;
use App\Models\Setting;
use App\Models\LabResult;
use App\Models\Bill;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;
use App\Models\User;

class PatientController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = Patient::query();

        if (strtolower(Auth::user()->role) === 'doctor') {
            $query->where(function($q) {
                $q->whereHas('appointments', function($sub) {
                    $sub->where('clinician_id', Auth::id());
                })->orWhereHas('admissions', function($sub) {
                    $sub->where('admitting_doctor_id', Auth::id());
                });
            });
        }

        $query->when($request->input('search'), function ($query, $search) {
            $query->where('uhid', 'like', "%{$search}%")
                  ->orWhere('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('primary_phone', 'like', "%{$search}%");
        });

        $patients = $query->latest()->paginate(10)->withQueryString();

        return Inertia::render('Patients/Index', [
            'patients' => $patients,
            'filters' => $request->only(['search']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('Patients/Create', [
            'providers' => InsuranceProvider::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    /**
     * Smart Duplicate Check (AJAX)
     * Triggered when Name + DOB + Phone are present.
     */
    public function checkDuplicate(Request $request)
    {
        $name = $request->input('full_name');
        $phone = $request->input('primary_phone'); // e.g. 90777888
        $dob = $request->input('date_of_birth');
        $email = $request->input('email');

        $query = Patient::query();

        $query->where(function($q) use ($name, $phone, $dob, $email) {
            // 1. Strict Phone Match (Strongest indicator)
            if ($phone) {
                // Check for phone with or without leading zeros or country code variations
                $q->orWhere('primary_phone', 'like', '%' . ltrim($phone, '0') . '%');
            }

            // 2. Email Match
            if ($email) {
                $q->orWhere('email', $email);
            }

            // 3. Smart Name + DOB Match
            // If Name is fuzzy similar AND Date of Birth matches exactly -> Duplicate
            if ($name && $dob) {
                $q->orWhere(function($sub) use ($name, $dob) {
                    $sub->whereDate('date_of_birth', $dob)
                        ->where(function($nameSub) use ($name) {
                            // Split input name into parts
                            $parts = explode(' ', $name);
                            foreach($parts as $part) {
                                if (strlen($part) > 2) {
                                    // Use SOUNDEX to find phonetic matches (e.g. "Mohamad" vs "Mohammad")
                                    $nameSub->orWhereRaw("SOUNDEX(first_name) = SOUNDEX(?)", [$part])
                                            ->orWhereRaw("SOUNDEX(last_name) = SOUNDEX(?)", [$part]);
                                }
                            }
                        });
                });
            }
        });

        $duplicates = $query->limit(5)->get();

        return response()->json(['duplicates' => $duplicates]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'full_name' => 'required|string|max:200',
            'date_of_birth' => 'required|date|before:today',
            'gender' => 'required|string',
            'blood_group' => 'nullable|string|max:5',
            'primary_phone_country_code' => 'required|string|max:5',
            'primary_phone' => 'required|string|max:20',
            'email' => ['nullable', 'email', Rule::unique('patients')->whereNull('deleted_at')],
            'allergies' => 'nullable|string', // Comma separated
            'addresses' => 'present|array',
            'addresses.*.type' => 'required|string',
            'addresses.*.street' => 'required|string|max:255',
            'addresses.*.city' => 'nullable|string|max:255',
            'addresses.*.state' => 'nullable|string|max:255',
            'addresses.*.country' => 'required|string|max:255',
            'addresses.*.country_iso' => 'required|string|max:5',
            'addresses.*.postal_code' => 'nullable|string|max:255',
            'insurance_provider_id' => 'nullable|exists:insurance_providers,id',
            'policy_number' => 'nullable|string|max:255',
            'photo' => 'nullable|image|max:2048',
        ]);

        // Format Allergies Array
        $allergiesArray = null;
        if (!empty($validatedData['allergies'])) {
            $allergiesArray = array_map('trim', explode(',', $validatedData['allergies']));
        }

        // Format Phone Number Logic
        $countryCode = Str::startsWith($validatedData['primary_phone_country_code'], '+')
            ? $validatedData['primary_phone_country_code']
            : '+' . $validatedData['primary_phone_country_code'];

        // Strip leading zero from local number if present
        $localPhone = ltrim($validatedData['primary_phone'], '0');

        // Combine for DB storage
        $fullPhoneNumber = $countryCode . $localPhone;

        // Default password is local phone number (without country code)
        // Note: Model uses 'hashed' cast, so we pass plain text here to avoid double hashing.
        $defaultPassword = $localPhone;

        // Split Full Name
        $nameParts = explode(' ', $validatedData['full_name'], 2);
        $firstName = $nameParts[0];
        $lastName = $nameParts[1] ?? '';

        // Email Generation Logic (Robust, Short, Transliterated)
        $emailToSave = $validatedData['email'] ?? null;
        if (empty($emailToSave)) {
            $transliteratedFirst = Str::slug($firstName, '');
            $transliteratedLast = Str::slug($lastName, '');

            // Format: First letter of first name + last name (e.g., akhalig)
            $baseEmail = substr($transliteratedFirst, 0, 1) . $transliteratedLast;
            $baseEmail = strtolower(preg_replace('/[^a-z0-9]/i', '', $baseEmail)); // Strip non-alphanumeric

            $yearOfBirth = Carbon::parse($validatedData['date_of_birth'])->year;
            $proposedEmail = $baseEmail . $yearOfBirth . '@hms.local';

            // Ensure uniqueness
            $counter = 1;
            while (Patient::where('email', $proposedEmail)->exists()) {
                // Append random letter and number
                $randomSuffix = chr(rand(97, 122)) . rand(1, 9);
                $proposedEmail = $baseEmail . $randomSuffix . '@hms.local';
                $counter++;
            }
            $emailToSave = $proposedEmail;
        }

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('patients/photos', 'public');
        }

        DB::transaction(function () use ($validatedData, $firstName, $lastName, $fullPhoneNumber, $defaultPassword, $emailToSave, $allergiesArray, $photoPath) {
            // Generate UHID Sequence
            $lastUhIdNumeric = Setting::where('key', 'last_uhid_numeric')->value('value') ?? 0;
            $newUhId = 'P' . str_pad($lastUhIdNumeric + 1, 5, '0', STR_PAD_LEFT);

            $patient = Patient::create([
                'first_name' => $firstName,
                'last_name' => $lastName,
                'date_of_birth' => $validatedData['date_of_birth'],
                'gender' => $validatedData['gender'],
                'blood_group' => $validatedData['blood_group'] ?? null,
                'primary_phone_country_code' => $validatedData['primary_phone_country_code'],
                'primary_phone' => $fullPhoneNumber,
                'email' => $emailToSave, // Use generated/cleaned email
                'allergies' => $allergiesArray,
                'addresses' => $validatedData['addresses'],
                'patient_portal_password_hash' => Hash::make($defaultPassword), // Standard hash for DB
                'uhid' => $newUhId,
                'created_by_user_id' => Auth::id(),
                'photo_capture_path' => $photoPath,
            ]);

            // Create patient user record for portal login
            $username = strtolower(Str::slug($firstName, '')) . Carbon::parse($validatedData['date_of_birth'])->year;

            // Check for username collision and append random chars if exists
            while (User::where('email', $username)->exists()) {
                $username .= Str::lower(Str::random(2));
            }

            User::create([
                'name' => $firstName . ' ' . $lastName,
                'email' => $username, // Used as login username
                'password' => Hash::make($defaultPassword), // Phone number w/o country code
                'role' => 'patient',
                'linked_patient_id' => $patient->id
            ]);

            // Increment UHID Sequence
            Setting::updateOrCreate(['key' => 'last_uhid_numeric'], ['value' => $lastUhIdNumeric + 1]);

            // Add Insurance Policy if provided during registration
            if (!empty($validatedData['insurance_provider_id'])) {
                $patient->insurancePolicies()->create([
                    'insurance_provider_id' => $validatedData['insurance_provider_id'],
                    'policy_number' => $validatedData['policy_number'],
                    'is_primary' => true,
                    'start_date' => now(),
                    'end_date' => now()->addYear()
                ]);
            }
        });

        return redirect()->route('patients.index')->with('success', 'Patient registered successfully.');
    }

    /**
     * Display the specified resource.
     * Used for the Patient Dashboard / Profile View.
     */
    public function show(Patient $patient): Response
    {
        // Security Check: If user is a Doctor, verify they have a clinical relationship with this patient
        $user = Auth::user();
        if ($user->role === 'doctor' || $user->role === 'clinician') {
            $hasRelationship = \App\Models\Appointment::where('patient_id', $patient->id)
                ->where('clinician_id', $user->id)->exists()
                || \App\Models\Order::where('patient_id', $patient->id)->where('clinician_id', $user->id)->exists()
                || \App\Models\Admission::where('patient_id', $patient->id)->where('admitting_doctor_id', $user->id)->exists();

            if (!$hasRelationship) {
                abort(403, 'Unauthorized. You do not have an active clinical relationship with this patient.');
            }
        }

        // Eager load relationships for the dashboard to prevent N+1 queries
        $patient->load([
            // Vitals: Load latest 5 for quick view
            'vitals' => fn($q) => $q->latest()->take(5),
            'vitals.recorder', // Who took the vitals

            // Orders & Results
            'orders.items.service',
            'orders.items.labResult', // Eager load result to show status inline

            // Admissions History
            'admissions',

            // Billing History
            'bills',

            // Insurance Info
            'insurancePolicies.provider',

            // Clinical History (Past Consultations)
            'clinicalNotes',
        ]);

        // Note: 'allergies' is a JSON column cast to array in the model,
        // so it does not need to be loaded as a relationship.

        return Inertia::render('Patients/Show', [
            'patient' => $patient,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Patient $patient): Response
    {
        $patient->load('insurancePolicies.provider');

        return Inertia::render('Patients/Edit', [
            'patient' => $patient,
            'providers' => InsuranceProvider::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Patient $patient)
    {
        Log::info('Update triggered. hasFile photo: ' . ($request->hasFile('photo') ? 'YES' : 'NO'));
        Log::info('photo post data type: ' . gettype($request->input('photo')));
        
        $validatedData = $request->validate([
            'full_name' => 'required|string|max:200',
            'date_of_birth' => 'required|date',
            'gender' => 'required|string',
            'blood_group' => 'nullable|string|max:5',
            'primary_phone_country_code' => 'required|string|max:5',
            'primary_phone' => 'required|string|max:20',
            'email' => ['nullable', 'email', Rule::unique('patients')->ignore($patient->id)->whereNull('deleted_at')],
            'allergies' => 'nullable|string',
            'addresses' => 'present|array',
            'addresses.*.type' => 'required|string',
            'addresses.*.street' => 'required|string|max:255',
            'addresses.*.city' => 'nullable|string|max:255',
            'addresses.*.state' => 'nullable|string|max:255',
            'addresses.*.country' => 'required|string|max:255',
            'addresses.*.country_iso' => 'required|string|max:5',
            'addresses.*.postal_code' => 'nullable|string|max:255',
            'insurance_provider_id' => 'nullable|exists:insurance_providers,id',
            'policy_number' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'photo' => 'nullable|image|max:2048',
        ]);

        $allergiesArray = null;
        if (!empty($validatedData['allergies'])) {
            $allergiesArray = array_map('trim', explode(',', $validatedData['allergies']));
        }

        $countryCode = Str::startsWith($validatedData['primary_phone_country_code'], '+')
            ? $validatedData['primary_phone_country_code']
            : '+' . $validatedData['primary_phone_country_code'];
        $localPhone = ltrim($validatedData['primary_phone'], '0');
        $fullPhoneNumber = $countryCode . $localPhone;

        $nameParts = explode(' ', $validatedData['full_name'], 2);
        $firstName = $nameParts[0];
        $lastName = $nameParts[1] ?? '';

        $updateFields = [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'date_of_birth' => $validatedData['date_of_birth'],
            'gender' => $validatedData['gender'],
            'blood_group' => $validatedData['blood_group'] ?? null,
            'primary_phone_country_code' => $validatedData['primary_phone_country_code'],
            'primary_phone' => $fullPhoneNumber,
            'email' => $validatedData['email'] ?? $patient->email,
            'allergies' => $allergiesArray,
            'addresses' => $validatedData['addresses'],
        ];

        if ($request->hasFile('photo')) {
            $updateFields['photo_capture_path'] = $request->file('photo')->store('patients/photos', 'public');
        }

        $patient->update($updateFields);

        if ($request->filled('insurance_provider_id')) {
             $patient->insurancePolicies()->updateOrCreate(
                ['is_primary' => true],
                [
                    'insurance_provider_id' => $request->input('insurance_provider_id'),
                    'policy_number' => $request->input('policy_number'),
                    'start_date' => $request->input('start_date') ?? now(),
                    'end_date' => $request->input('end_date') ?? now()->addYear()
                ]
            );
        } else {
            // Remove primary policy if unselected
            $patient->insurancePolicies()->where('is_primary', true)->delete();
        }

        return redirect()->route('patients.show', $patient->id)->with('success', 'Patient record updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Patient $patient)
    {
        $patient->delete();
        return redirect()->route('patients.index')->with('success', 'Patient record archived.');
    }

    // --- API Methods for AJAX Calls ---

    /**
     * Search Patients for Dropdowns/Selects (AJAX)
     */
    public function search(Request $request)
    {
         $query = $request->input('query');

         if (empty($query)) {
             return response()->json([]);
         }

         $patients = Patient::where('first_name', 'like', "%{$query}%")
             ->orWhere('last_name', 'like', "%{$query}%")
             ->orWhere('uhid', 'like', "%{$query}%")
             ->orWhere('primary_phone', 'like', "%{$query}%")
             ->limit(20)
             ->get();

         return response()->json($patients);
    }

    /**
     * Get Invoice History (API)
     * Used by InvoiceHistoryModal.vue
     */
    public function invoiceHistory(Patient $patient)
    {
        try {
            $bills = $patient->bills()
                ->orderBy('created_at', 'desc')
                ->get();
            return response()->json($bills);
        } catch (\Exception $e) {
            Log::error("Invoice History Error: " . $e->getMessage());
            return response()->json(['error' => 'Failed to load invoices'], 500);
        }
    }

    /**
     * Get Abnormal Summary (API)
     * Used by AbnormalResultsSummary.vue to show red flags
     */
    public function abnormalSummary(Patient $patient)
    {
        try {
            // 1. Latest Vitals Check
            $latestVital = $patient->vitals()->latest()->first();
            $vitalAlerts = [];

            if ($latestVital) {
                if ($latestVital->bp_systolic > 140 || $latestVital->bp_systolic < 90) $vitalAlerts[] = 'Abnormal BP';
                if ($latestVital->heart_rate > 100 || $latestVital->heart_rate < 60) $vitalAlerts[] = 'Abnormal HR';
                if ($latestVital->temperature_celsius > 37.5) $vitalAlerts[] = 'Fever';
                if ($latestVital->oxygen_saturation < 95) $vitalAlerts[] = 'Low SpO2';
            }

            // 2. Critical Lab Results Check
            // We query LabResults linked to this patient via Order Items
            $criticalLabs = LabResult::whereHas('orderItem.order', function($q) use ($patient) {
                    $q->where('patient_id', $patient->id);
                })
                ->where(function($q) {
                    $q->where('flag', 'like', '%High%')
                      ->orWhere('flag', 'like', '%Low%')
                      ->orWhere('flag', 'like', '%Critical%');
                })
                ->with(['test', 'orderItem.service']) // Eager load names
                ->latest()
                ->take(5)
                ->get();

            // Transform for frontend consistency
            $labAlerts = $criticalLabs->map(function($res) {
                $testName = $res->test ? $res->test->name : ($res->orderItem->service->name ?? 'Unknown Test');
                return [
                    'id' => $res->id,
                    'test_name' => $testName,
                    // Added nested object to satisfy frontend expectation: lab.test.name
                    'test' => ['name' => $testName],
                    'result_value' => $res->result_value,
                    'units' => $res->units,
                    'reference_range' => $res->reference_range,
                    'flag' => $res->flag
                ];
            });

            return response()->json([
                'vitals_alert' => $vitalAlerts,
                'critical_labs' => $labAlerts
            ]);

        } catch (\Exception $e) {
            Log::error("Abnormal Summary Error: " . $e->getMessage());
            return response()->json(['error' => 'Failed to load summary'], 500);
        }
    }

    /**
     * Mark Patient as Deceased (Quick Action)
     */
    public function markDeceased(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'date_of_death' => 'required|date',
            'cause_of_death' => 'nullable|string|max:255'
        ]);

        $patient->update([
            'is_deceased' => true,
            'date_of_death' => $validated['date_of_death'],
            'cause_of_death' => $validated['cause_of_death']
        ]);

        return back()->with('success', 'Patient marked as deceased.');
    }
}
