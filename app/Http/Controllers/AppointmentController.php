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
use App\Services\NotificationService;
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

        // --- CLINIC FILTERING ---
        // For Doctors: They see ONLY their own appointments (via clinician_id).
        //   -> skipClinic scope since many appointments may have NULL or mismatched clinic_id.
        // For Admin/Reception: They see appointments scoped to their assigned clinics.
        if (in_array(strtolower($user->role), ['doctor', 'clinician'])) {
            $query->where('clinician_id', $user->id);
        } else {
            // Scope by user's assigned clinics (for admins/receptionists)
            $this->scopeForUserClinics($query);

            // Specific Clinic Filter from Dropdown (UI Filter)
            if ($clinicId) {
                $query->where('clinic_id', $clinicId);
            }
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

            if (in_array(strtolower($user->role), ['doctor', 'clinician'])) {
                $searchQuery->where('clinician_id', $user->id);
            } else {
                $this->scopeForUserClinics($searchQuery);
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
        if (in_array(strtolower($user->role), ['doctor', 'clinician'])) {
            $cliniciansQuery->where('id', $user->id);
        }
        $clinicians = $cliniciansQuery->orderBy('name')->get(['id', 'name', 'speciality']);

        // Available Clinics for Dropdown (If user has multiple)
        $userClinics = [];
        if ($user->role === 'Admin' || $user->role === 'Super Admin') {
            $userClinics = Clinic::active()->get(['id', 'name']);
        } else {
            $userClinics = $user->clinics()->active()->get(['clinics.id', 'name']);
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
        $user = Auth::user();
        $isDoctor = in_array(strtolower($user->role), ['doctor', 'clinician']);

        $validatedData = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'clinician_id' => 'required|exists:users,id',
            'clinic_id' => 'nullable|exists:clinics,id',
            'appointment_time' => 'required|date',
            'reason_for_visit' => 'nullable|string|max:1000',
            'duration_minutes' => 'nullable|integer|min:5|max:120'
        ]);

        // Auto-assign clinic if not provided but doctor belongs to one
        if (empty($validatedData['clinic_id'])) {
            $doctor = User::with('clinics')->find($validatedData['clinician_id']);
            if ($doctor && $doctor->clinics->isNotEmpty()) {
                $validatedData['clinic_id'] = $doctor->clinics->first()->id;
            }
        }

        try {
            $appointmentTime = Carbon::createFromFormat('Y-m-d\TH:i', $validatedData['appointment_time'], config('app.timezone'));
        } catch (\Throwable $e) {
            $appointmentTime = Carbon::parse($validatedData['appointment_time'], config('app.timezone'));
        }

        $duration = $validatedData['duration_minutes'] ?? 15;
        $endTime = $appointmentTime->copy()->addMinutes($duration);

        // Check for conflicts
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

        $appointment = DB::transaction(function () use ($validatedData, $appointmentTime, $duration, $isDoctor, $user) {
            $status = $isDoctor ? 'Requested' : 'Scheduled';

            $appointment = Appointment::create([
                'patient_id' => $validatedData['patient_id'],
                'clinician_id' => $validatedData['clinician_id'],
                'clinic_id' => $validatedData['clinic_id'] ?? null,
                'appointment_time' => $appointmentTime,
                'duration_minutes' => $duration,
                'reason_for_visit' => $validatedData['reason_for_visit'] ?? null,
                'status' => $status,
                'created_by_user_id' => $user->id,
                'requested_by' => $isDoctor ? $user->id : null,
            ]);

            // Only create bill for scheduled appointments (Admin/Reception)
            if (!$isDoctor) {
                $bill = Bill::firstOrCreate(
                    ['appointment_id' => $appointment->id],
                    ['patient_id' => $appointment->patient_id, 'status' => 'Unpaid', 'created_by_user_id' => $user->id]
                );

                $consultationService = Service::where('name', 'Consultation')->first();
                if ($consultationService) {
                    if (!$bill->items()->where('service_id', $consultationService->id)->exists()) {
                        $bill->addService($consultationService, 1);
                    }
                }

                // Notify Doctor if booked by someone else
                $doctor = User::find($validatedData['clinician_id']);
                if ($doctor && $doctor->id !== $user->id) {
                    $doctor->notify(new AppNotification(
                        'New Appointment',
                        "Patient booked for {$appointmentTime->format('H:i')}.",
                        route('consultation.create', $appointment->id),
                        'info'
                    ));
                }
            }

            return $appointment;
        });

        if ($isDoctor) {
            // Notify Reception about the doctor's request
            try {
                $patient = Patient::find($validatedData['patient_id']);
                $patientName = $patient ? $patient->full_name : 'Patient';
                
                NotificationService::notifyRole(
                    ['Reception', 'Receptionist', 'reception', 'Admin'],
                    '📅 Staff Appointment Request',
                    "Dr. {$user->name} has requested an appointment for {$patientName} on " . $appointmentTime->format('d M Y, H:i') . '.',
                    route('appointment-requests.index'),
                    'info'
                );
            } catch (\Throwable $e) {
                \Log::warning('Doctor appointment request notification failed: ' . $e->getMessage());
            }

            return redirect()->back()->with('success', "Appointment request sent to reception.");
        }

        return redirect()->back()->with('success', "Appointment confirmed.");
    }

    public function update(Request $request, Appointment $appointment)
    {
        $validatedData = $request->validate([
            'clinician_id' => 'required|exists:users,id',
            'clinic_id' => 'nullable|exists:clinics,id',
            'appointment_time' => 'required|date',
            'reason_for_visit' => 'nullable|string|max:1000',
            'duration_minutes' => 'nullable|integer|min:5|max:120'
        ]);

        try {
            $appointmentTime = Carbon::createFromFormat('Y-m-d\TH:i', $validatedData['appointment_time'], config('app.timezone'));
        } catch (\Throwable $e) {
            $appointmentTime = Carbon::parse($validatedData['appointment_time'], config('app.timezone'));
        }

        $duration = $validatedData['duration_minutes'] ?? 15;
        $endTime = $appointmentTime->copy()->addMinutes($duration);

        $conflict = Appointment::where('clinician_id', $validatedData['clinician_id'])
            ->where('id', '!=', $appointment->id) // Exclude current appointment
            ->where('status', '!=', 'Cancelled')
            ->where(function ($q) use ($appointmentTime, $endTime) {
                $q->whereBetween('appointment_time', [$appointmentTime, $endTime])
                  ->orWhereRaw('DATE_ADD(appointment_time, INTERVAL duration_minutes MINUTE) > ? AND appointment_time < ?', [$appointmentTime, $endTime]);
            })
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages(['appointment_time' => 'The selected clinician is already booked during this time slot.']);
        }

        $appointment->update([
            'clinician_id' => $validatedData['clinician_id'],
            'clinic_id' => $validatedData['clinic_id'] ?? null,
            'appointment_time' => $appointmentTime,
            'duration_minutes' => $duration,
            'reason_for_visit' => $validatedData['reason_for_visit'] ?? null,
        ]);

        return redirect()->back()->with('success', "Appointment updated successfully.");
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

        $user = Auth::user();
        $patient = $user->linked_patient_id ? Patient::find($user->linked_patient_id) : Patient::where('email', $user->email)->firstOrFail();

        Appointment::create([
            'patient_id'       => $patient->id,
            'clinician_id'     => $validatedData['clinician_id'],
            'appointment_time' => $appointmentTime,
            'reason_for_visit' => $validatedData['reason_for_visit'],
            'status'           => 'Requested',
            'created_by_user_id' => Auth::id(),
        ]);

        // Automated Reception Message
        $receptionist = User::where('role', 'like', '%reception%')->first() ?? User::where('role', 'Admin')->first();
        if ($receptionist) {
            $conversation = \App\Models\Conversation::firstOrCreate([
                'patient_id'   => $patient->id,
                'clinician_id' => $receptionist->id,
            ]);

            $conversation->messages()->create([
                'sender_id' => $receptionist->id,
                'body'      => "Hello {$patient->first_name}, your appointment request for " . ($validatedData['reason_for_visit'] ?? 'consultation') . " on " . $appointmentTime->format('M d, Y H:i') . " has been received. Our team will review it and notify you shortly.",
            ]);
        }

        // ── NOTIFICATION: Inform reception & admin that a patient has submitted a booking request ──
        try {
            $doctor      = User::find($validatedData['clinician_id']);
            $doctorName  = $doctor ? $doctor->name : 'the selected doctor';
            $patientName = $patient->first_name . ' ' . $patient->last_name;

            NotificationService::notifyRole(
                ['Reception', 'Receptionist', 'reception', 'Admin'],
                '📅 New Appointment Request',
                "{$patientName} has requested an appointment with {$doctorName} on " . $appointmentTime->format('d M Y, H:i') . '.',
                route('appointment-requests.index'),
                'info'
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Appointment request notification failed: ' . $e->getMessage());
        }

        return redirect()->route('portal.appointments')->with('success', 'Appointment requested successfully.');
    }
}
