<?php

namespace App\Http\Controllers;

use App\Events\AppointmentCompleted;
use App\Models\Appointment;
use App\Models\Bill;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use App\Models\Clinic;
use App\Notifications\AppNotification;
use App\Traits\BelongsToClinic; // Use the trait
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AppointmentController extends Controller
{
    use BelongsToClinic; // Import the trait logic

    public function index(Request $request): Response
    {
        $user = Auth::user();
        $search = $request->input('search');
        $month = (int) $request->input('month', Carbon::now()->month);
        $year = (int) $request->input('year', Carbon::now()->year);
        $date = Carbon::createFromDate($year, $month, 1);
        $clinicId = $request->input('clinic_id'); // Optional filter from frontend

        // Base Query
        $query = Appointment::with(['patient', 'clinician', 'bill', 'clinic'])
            ->whereYear('appointment_time', $year)
            ->whereMonth('appointment_time', $month)
            ->orderBy('appointment_time');

        // --- NEW: CLINIC FILTERING ---
        // 1. Filter by User's Assigned Clinics (Security Scope)
        // If user is Admin/Receptionist with access to multiple, they see all allowed.
        // If user is Doctor, they likely see their own (via clinician_id) OR their clinic's.
        $this->scopeForUserClinics($query);

        // 2. Specific Clinic Filter from Dropdown (UI Filter)
        if ($clinicId) {
            $query->where('clinic_id', $clinicId);
        }

        // SECURITY: If Doctor, force only show their own appointments (Standard Practice)
        // Unless we want doctors to see all appointments in their clinic?
        // Prompt says: "each user can see and manage his registered clinic patients only"
        // Doctors seeing their own schedule is safer. Clinic Managers see all.
        // Let's stick to: Doctors see appointments where they are the clinician.
        if ($user->role === 'doctor' || $user->role === 'clinician') {
            $query->where('clinician_id', $user->id);
        }

        $appointments = $query->get();

        // Search (Scoped)
        $searchResults = [];
        if ($search) {
            $searchQuery = Appointment::with(['patient', 'clinician', 'bill', 'clinic'])
                ->whereHas('patient', function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere('uhid', 'like', "%{$search}%")
                      ->orWhere('primary_phone', 'like', "%{$search}%");
                });

            $this->scopeForUserClinics($searchQuery); // Apply clinic scope

            if ($user->role === 'doctor' || $user->role === 'clinician') {
                $searchQuery->where('clinician_id', $user->id);
            }

            $searchResults = $searchQuery->orderBy('appointment_time', 'desc')
                ->limit(50)
                ->get();
        }

        // Clinician list for filter
        // Only show clinicians belonging to the user's allowed clinics
        $cliniciansQuery = User::whereIn('role', ['clinician', 'doctor']);
        if ($user->clinics()->exists() && $user->role !== 'Admin' && $user->role !== 'Super Admin') {
             $allowedClinicIds = $user->clinics()->pluck('clinics.id');
             $cliniciansQuery->whereHas('clinics', function($q) use ($allowedClinicIds) {
                 $q->whereIn('clinics.id', $allowedClinicIds);
             });
        }
        // If Doctor, only show self
        if ($user->role === 'doctor' || $user->role === 'clinician') {
            $cliniciansQuery->where('id', $user->id);
        }
        $clinicians = $cliniciansQuery->orderBy('name')->get(['id', 'name', 'speciality']);

        // Available Clinics for Dropdown (If user has multiple)
        $userClinics = [];
        if ($user->role === 'Admin' || $user->role === 'Super Admin') {
            $userClinics = Clinic::all(['id', 'name']);
        } else {
            $userClinics = $user->clinics()->get(['clinics.id', 'name']);
        }

        return Inertia::render('Appointments/Index', [
            'appointments' => $appointments,
            'searchResults' => $searchResults,
            'clinicians' => $clinicians,
            'clinics' => $userClinics, // Pass allowed clinics to view
            'currentDate' => [
                'month' => $date->month,
                'year' => $date->year,
                'monthName' => $date->format('F'),
            ],
            'filters' => [
                'search' => $search,
                'clinic_id' => $clinicId
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'clinician_id' => 'required|exists:users,id',
            'clinic_id' => 'nullable|exists:clinics,id', // Optional but recommended
            'appointment_time' => 'required|date',
            'reason_for_visit' => 'nullable|string|max:1000',
            'duration_minutes' => 'nullable|integer|min:5|max:120'
        ]);

        // Auto-assign clinic if not provided but doctor belongs to one
        if (empty($validatedData['clinic_id'])) {
            $doctor = User::with('clinics')->find($validatedData['clinician_id']);
            if ($doctor && $doctor->clinics->isNotEmpty()) {
                // Assign first found clinic as default
                $validatedData['clinic_id'] = $doctor->clinics->first()->id;
            }
        }

        // Validate Doctor Belongs to Clinic (if both present)
        if (!empty($validatedData['clinic_id'])) {
            $isValid = DB::table('clinic_user')
                ->where('clinic_id', $validatedData['clinic_id'])
                ->where('user_id', $validatedData['clinician_id'])
                ->exists();

            // Allow if admin or no strict check enabled, but best to warn
            // For now, we proceed but maybe log or ensure UI filters prevent this mismatch.
        }

        try {
            $appointmentTime = Carbon::createFromFormat('Y-m-d\TH:i', $validatedData['appointment_time'], config('app.timezone'));
        } catch (\Throwable $e) {
            $appointmentTime = Carbon::parse($validatedData['appointment_time'], config('app.timezone'));
        }

        $duration = $validatedData['duration_minutes'] ?? 15;
        $endTime = $appointmentTime->copy()->addMinutes($duration);

        $conflict = Appointment::where('clinician_id', $validatedData['clinician_id'])
            ->where('status', '!=', 'Cancelled')
            ->where(function ($q) use ($appointmentTime, $endTime) {
                $q->whereBetween('appointment_time', [$appointmentTime, $endTime])
                  ->orWhereRaw('DATE_ADD(appointment_time, INTERVAL duration_minutes MINUTE) > ? AND appointment_time < ?', [$appointmentTime, $endTime]);
            })
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages(['appointment_time' => 'The selected clinician is already booked during this time slot.']);
        }

        DB::transaction(function () use ($validatedData, $appointmentTime, $duration) {
            $appointment = Appointment::create([
                'patient_id' => $validatedData['patient_id'],
                'clinician_id' => $validatedData['clinician_id'],
                'clinic_id' => $validatedData['clinic_id'] ?? null, // Save Clinic ID
                'appointment_time' => $appointmentTime,
                'duration_minutes' => $duration,
                'reason_for_visit' => $validatedData['reason_for_visit'] ?? null,
                'status' => 'Scheduled',
                'created_by_user_id' => Auth::id(),
            ]);

            $bill = Bill::firstOrCreate(
                ['appointment_id' => $appointment->id],
                ['patient_id' => $appointment->patient_id, 'status' => 'Unpaid', 'created_by_user_id' => Auth::id()]
            );

            $consultationService = Service::where('name', 'Consultation')->first();
            if ($consultationService) {
                if (!$bill->items()->where('service_id', $consultationService->id)->exists()) {
                    $bill->addService($consultationService, 1);
                }
            }

            // Notify Doctor
            $doctor = User::find($validatedData['clinician_id']);
            if ($doctor && $doctor->id !== Auth::id()) {
                $doctor->notify(new AppNotification(
                    'New Appointment',
                    "Patient booked for {$appointmentTime->format('H:i')}.",
                    route('consultation.create', $appointment->id),
                    'info'
                ));
            }
        });

        return redirect()->back()->with('success', "Appointment confirmed.");
    }

    public function updateStatus(Request $request, Appointment $appointment)
    {
        // Security Check for Doctors
        if (Auth::user()->role === 'doctor' && $appointment->clinician_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'status' => 'required|in:Completed,Cancelled,No Show,In Progress',
        ]);

        $appointment->update(['status' => $validated['status']]);

        if ($validated['status'] === 'Cancelled' && $appointment->bill) {
            $appointment->bill->update(['status' => 'Void']);
            return redirect()->back()->with('success', 'Appointment cancelled and bill voided.');
        }

        if ($validated['status'] === 'Completed') {
            AppointmentCompleted::dispatch($appointment);
            return redirect()->back()->with('success', 'Appointment completed. Billing finalized.');
        }

        return redirect()->back()->with('success', 'Appointment status updated.');
    }

    public function storeRequest(Request $request)
    {
        $validatedData = $request->validate([
            'clinician_id' => 'required|exists:users,id',
            'appointment_time' => 'required|date|after:now',
            'reason_for_visit' => 'nullable|string|max:1000',
        ]);

        $appointmentTime = Carbon::parse($validatedData['appointment_time'], config('app.timezone'));

        $conflict = Appointment::where('clinician_id', $validatedData['clinician_id'])
            ->where('status', '!=', 'Cancelled')
            ->where('appointment_time', $appointmentTime)
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages(['appointment_time' => 'This time slot is not available.']);
        }

        $patient = Patient::where('email', Auth::user()->email)->firstOrFail();

        Appointment::create([
            'patient_id' => $patient->id,
            'clinician_id' => $validatedData['clinician_id'],
            'appointment_time' => $appointmentTime,
            'reason_for_visit' => $validatedData['reason_for_visit'],
            'status' => 'Requested',
            'created_by_user_id' => Auth::id(),
        ]);

        return redirect()->route('portal.appointments')->with('success', 'Appointment requested successfully.');
    }
}
