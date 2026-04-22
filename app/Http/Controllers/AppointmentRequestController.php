<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Bill;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class AppointmentRequestController extends Controller
{
    /**
     * Display all appointment requests pending review.
     */
    public function index(Request $request)
    {
        $query = Appointment::where('status', 'Requested')
            ->with([
                'patient:id,first_name,last_name,uhid,primary_phone,gender,date_of_birth',
                'clinic:id,name',
                'clinician:id,name,role',
            ])
            ->orderBy('created_at', 'desc');

        // Filter by clinic if provided
        if ($request->filled('clinic_id')) {
            $query->where('clinic_id', $request->clinic_id);
        }

        $requests = $query->paginate(15)->through(function ($appt) {
            $requester = $appt->requested_by ? User::find($appt->requested_by) : null;
            return [
                'id' => $appt->id,
                'patient' => $appt->patient ? [
                    'id' => $appt->patient->id,
                    'name' => $appt->patient->full_name,
                    'uhid' => $appt->patient->uhid,
                    'gender' => $appt->patient->gender,
                    'age' => $appt->patient->age,
                ] : null,
                'clinic' => $appt->clinic,
                'clinician' => $appt->clinician,
                'appointment_time' => $appt->appointment_time?->format('Y-m-d\TH:i'),
                'notes' => $appt->notes,
                'requested_by_name' => $requester?->name ?? 'System',
                'requested_by_role' => $requester?->role ?? '',
                'created_at' => $appt->created_at->diffForHumans(),
            ];
        });

        $clinics = Clinic::select('id', 'name')->orderBy('name')->get();

        return Inertia::render('Reception/AppointmentRequests', [
            'requests' => $requests,
            'clinics' => $clinics,
            'filters' => $request->only('clinic_id'),
        ]);
    }

    /**
     * Approve an appointment request — confirms the appointment.
     */
    public function approve(Request $request, Appointment $appointment)
    {
        $request->validate([
            'appointment_time' => 'nullable|date|after:now',
            'clinic_id' => 'nullable|exists:clinics,id',
            'clinician_id' => 'nullable|exists:users,id',
        ]);

        if ($request->filled('appointment_time')) {
            $appointment->appointment_time = $request->appointment_time;
        }
        if ($request->filled('clinic_id')) {
            $appointment->clinic_id = $request->clinic_id;
        }
        if ($request->filled('clinician_id')) {
            $appointment->clinician_id = $request->clinician_id;
        }

        $appointment->status = 'Scheduled';
        $appointment->save();

        // Ensure billing exists for the confirmed appointment
        try {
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
        } catch (\Exception $e) {
            \Log::warning('Billing creation failed during appointment approval: ' . $e->getMessage());
        }

        // Send notification to requester
        if ($appointment->requested_by) {
            try {
                $requester = User::find($appointment->requested_by);
                if ($requester) {
                    NotificationService::notifyUser(
                        $requester,
                        "Appointment Approved",
                        "✅ Appointment request approved for patient {$appointment->patient?->full_name}",
                        "/patients/{$appointment->patient_id}",
                        'success'
                    );
                }
            } catch (\Exception $e) { /* silent */ }
        }

        // Send confirmation message to patient via internal messaging
        $this->sendPatientMessage(
            $appointment,
            "✅ Your appointment has been confirmed!\n\n"
            . "📅 Date: " . ($appointment->appointment_time?->format('d M Y h:i A') ?? 'TBD') . "\n"
            . "🏥 Clinic: " . ($appointment->clinic?->name ?? 'To be assigned') . "\n\n"
            . "Please arrive 15 minutes before your scheduled time.\n"
            . "Reply to this message if you have any questions."
        );

        return back()->with('success', 'Appointment approved and patient notified.');
    }

    /**
     * Reject an appointment request.
     */
    public function reject(Request $request, Appointment $appointment)
    {
        $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $appointment->status = 'Cancelled';
        $appointment->notes = ($appointment->notes ?? '') . "\n[REJECTED] " . ($request->reason ?? 'No reason provided');
        $appointment->save();

        // Notify requester
        if ($appointment->requested_by) {
            try {
                $requester = User::find($appointment->requested_by);
                if ($requester) {
                    NotificationService::notifyUser(
                        $requester,
                        "Appointment Declined",
                        "❌ Appointment request declined. Reason: " . ($request->reason ?? 'N/A'),
                        null,
                        'danger'
                    );
                }
            } catch (\Exception $e) { /* silent */ }
        }

        // Notify patient
        $this->sendPatientMessage(
            $appointment,
            "We're sorry, your appointment request could not be confirmed at this time.\n\n"
            . "Reason: " . ($request->reason ?? 'Schedule unavailability') . "\n\n"
            . "Please contact the reception desk to reschedule."
        );

        return back()->with('success', 'Appointment rejected and patient notified.');
    }

    /**
     * Send an internal chat message to the patient.
     */
    private function sendPatientMessage(Appointment $appointment, string $message): void
    {
        try {
            $patient = $appointment->patient;
            if (!$patient) return;

            // Find the reception bot / system user
            $systemUser = User::where('role', 'Reception')->first()
                ?? User::where('role', 'Admin')->first()
                ?? User::first();

            if (!$systemUser) return;

            // Find or create a direct conversation with the patient
            // Patient might have a user account via patient portal
            $patientUserId = null;

            // Check if patient has a portal account linked
            $patientUser = User::where('email', $patient->email)
                ->where('role', 'Patient')
                ->first();

            if (!$patientUser) return; // Patient has no chat account

            // Find existing direct conversation or create one
            $conversation = ChatConversation::where('type', 'direct')
                ->whereHas('participants', fn($q) => $q->where('user_id', $systemUser->id))
                ->whereHas('participants', fn($q) => $q->where('user_id', $patientUser->id))
                ->first();

            if (!$conversation) {
                $conversation = ChatConversation::create([
                    'type' => 'direct',
                    'created_by' => $systemUser->id,
                ]);
                $conversation->participants()->attach([$systemUser->id, $patientUser->id]);
            }

            // Send the message
            ChatMessage::create([
                'chat_conversation_id' => $conversation->id,
                'sender_id' => $systemUser->id,
                'body' => $message,
                'type' => 'text',
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Patient message error: " . $e->getMessage());
        }
    }
}
