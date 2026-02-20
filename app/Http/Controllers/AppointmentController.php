<?php

namespace App\Http\Controllers;

use App\Events\AppointmentCompleted;
use App\Models\Appointment;
use App\Models\Bill;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use App\Notifications\AppNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AppointmentController extends Controller
{
    public function index(Request $request): Response
    {
        $user = Auth::user();
        $search = $request->input('search');
        $month = (int) $request->input('month', Carbon::now()->month);
        $year = (int) $request->input('year', Carbon::now()->year);
        $date = Carbon::createFromDate($year, $month, 1);

        // Base Query
        $query = Appointment::with(['patient', 'clinician', 'bill'])
            ->whereYear('appointment_time', $year)
            ->whereMonth('appointment_time', $month)
            ->orderBy('appointment_time');

        // SECURITY: If Doctor, only show their own appointments
        if ($user->role === 'doctor' || $user->role === 'clinician') {
            $query->where('clinician_id', $user->id);
        }

        $appointments = $query->get();

        // Search (Scoped)
        $searchResults = [];
        if ($search) {
            $searchQuery = Appointment::with(['patient', 'clinician', 'bill'])
                ->whereHas('patient', function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere('uhid', 'like', "%{$search}%")
                      ->orWhere('primary_phone', 'like', "%{$search}%");
                });

            // Apply scope to search as well
            if ($user->role === 'doctor' || $user->role === 'clinician') {
                $searchQuery->where('clinician_id', $user->id);
            }

            $searchResults = $searchQuery->orderBy('appointment_time', 'desc')
                ->limit(50)
                ->get();
        }

        // Clinician list for filter (only show self if doctor)
        if ($user->role === 'doctor' || $user->role === 'clinician') {
            $clinicians = User::where('id', $user->id)->get(['id', 'name', 'speciality']);
        } else {
            $clinicians = User::whereIn('role', ['clinician', 'doctor'])->orderBy('name')->get(['id', 'name', 'speciality']);
        }

        return Inertia::render('Appointments/Index', [
            'appointments' => $appointments,
            'searchResults' => $searchResults,
            'clinicians' => $clinicians,
            'currentDate' => [
                'month' => $date->month,
                'year' => $date->year,
                'monthName' => $date->format('F'),
            ],
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'clinician_id' => 'required|exists:users,id',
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
