<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AiAssistant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\AiChatConversation;
use App\Models\AiChatMessage;

class AiController extends Controller
{
    protected $ai;

    public function __construct(AiAssistant $ai)
    {
        $this->ai = $ai;
    }

    /**
     * Enhanced AI query endpoint with patient context, system tools, availability, appointment requests.
     */
    public function ask(Request $request)
    {
        $request->validate([
            'prompt'     => 'required|string|max:2000',
            'type'       => 'required|in:explain,summary,interaction,interaction_check,diagnosis,general,patient_context,appointments,lab_summary,drug_suggest,inventory,services,management,availability,appointment_request',
            'model'      => 'nullable|string|in:v3,r1',
            'patient_id' => 'nullable|integer|exists:patients,id',
        ]);

        $user = Auth::user();
        $role = strtolower($user->role ?? '');

        // 1. Rate Limit (Global)
        if (!$this->ai->checkRateLimit($user)) {
            return response()->json([
                'answer' => "⚠️ **Usage Limit Reached**: 30 requests per hour. Try again later."
            ], 429);
        }

        $type = $request->input('type');
        $patientId = $request->input('patient_id');

        // 2. Patient Message Limit (10 General Messages)
        if ($user->role === 'Patient' || $user->role === 'patient') {
            $unlimitedTypes = ['availability', 'appointment_request'];
            if (!in_array($type, $unlimitedTypes)) {
                $msgKey = "ai_patient_mgmt_limit_" . $user->id;
                $msgCount = \Illuminate\Support\Facades\Cache::get($msgKey, 0);
                
                if ($msgCount >= 10) {
                    return response()->json([
                        'answer' => "⚠️ **AI Chat Limit Reached**: You have used your 10 general messages for today. You can still ask about **doctor availability** or **book an appointment**, but for general health questions, please consult your doctor directly."
                    ], 200);
                }
                
                \Illuminate\Support\Facades\Cache::put($msgKey, $msgCount + 1, now()->addDay());
            }
        }

        $input = $request->input('prompt');
        $model = ($request->input('model') === 'r1') ? 'deepseek-reasoner' : 'deepseek-chat';
        $clientProvidedPatientId = $request->input('patient_id');
        $type = $request->input('type');

        // ==== SECURE PATIENT IDENTITY OVERRIDE ====
        // Zero-trust frontend: Never trust the client provided patient_id if the user is a patient.
        if (in_array($role, ['patient'])) {
            try {
                $patientRecord = clone $user->patient ?? \App\Models\Patient::where('user_id', $user->id)->first();
                $patientId = $patientRecord ? $patientRecord->id : null;
            } catch (\Exception $e) { 
                $patientId = null;
            }
        } else {
            $patientId = $clientProvidedPatientId;
        }

        // Persistence: Find or create conversation
        $conversation = AiChatConversation::firstOrCreate([
            'user_id' => $user->id,
            'patient_id' => $patientId,
        ], [
            'title' => $patientId ? "Patient #{$patientId} Chat" : "General AI Chat"
        ]);

        // Save user message
        AiChatMessage::create([
            'ai_chat_conversation_id' => $conversation->id,
            'sender_type' => 'user',
            'body' => $input,
        ]);

        // === ROLE GATES ===
        $clinicalTypes = ['patient_context', 'appointments', 'lab_summary', 'drug_suggest', 'appointment_request'];
        if (in_array($type, $clinicalTypes) && !in_array($role, ['doctor', 'nurse', 'lab technician', 'laboratory', 'admin', 'super admin', 'reception', 'receptionist', 'patient'])) {
            return response()->json(['answer' => '🔒 Access denied. This feature is restricted to authorized staff.']);
        }

        if (in_array($type, ['patient_context', 'lab_summary', 'drug_suggest', 'appointment_request']) && !$patientId) {
            return response()->json(['answer' => '⚠️ Please link a patient (UHID) to use this feature.']);
        }

        if ($type === 'management' && !in_array($role, ['admin', 'super admin'])) {
            return response()->json(['answer' => '🔒 Management insights are restricted to administrators.']);
        }

        // Audit log
        if ($patientId && in_array($type, $clinicalTypes)) {
            Log::channel('daily')->info("AI_AUDIT: User #{$user->id} ({$user->name}, {$role}) → {$type} for patient #{$patientId}");
        }

        // ==== ANONYMIZATION LAYER ====
        $patientModel = $patientId ? \App\Models\Patient::find($patientId) : null;
        $safeInput = $this->ai->sanitize($input, $patientModel);

        try {
            $response = match ($type) {
                // General
                'explain' => $this->ai->explainMedicalTerm($safeInput),
                'interaction' => $this->ai->checkDrugInteractions(array_map('trim', explode(',', $safeInput))),

                // Patient tools
                'patient_context' => $this->ai->answerWithPatientContext($safeInput, $patientId, $user, $model),
                'appointments' => $this->ai->getPatientAppointments($patientId),
                'lab_summary' => $this->ai->getPatientLabSummary($patientId),
                'summary' => $this->ai->generateNarrativeConclusion($patientId),
                'drug_suggest' => $this->ai->getDrugSuggestions($patientId, $safeInput),

                // System tools
                'inventory' => $this->ai->getInventoryStatus($safeInput ?: 'all'),
                'services' => $this->ai->getServiceCatalog($safeInput),

                // AI Autonomous Tool Routing 
                'availability' => $this->ai->answerWithPatientContext($safeInput, $patientId, $user, $model),
                'appointment_request' => $this->ai->answerWithPatientContext($safeInput, $patientId, $user, $model),
                
                // Management
                'management' => $this->ai->answerManagementQuery($safeInput, $user, $model),

                // Default
                default => $patientId
                    ? $this->ai->answerWithPatientContext($safeInput, $patientId, $user, $model)
                    : $this->ai->answerQuery($safeInput, $user, $model),
            };

            // Post-process: translate UHID references to patient names (AI never saw the names)
            $response = AiAssistant::translateUhidToName($response, $patientId);

            // Save AI response
            AiChatMessage::create([
                'ai_chat_conversation_id' => $conversation->id,
                'sender_type' => 'ai',
                'body' => $response,
            ]);

            return response()->json(['answer' => $response]);
        } catch (\Exception $e) {
            Log::error('AI Controller Error: ' . $e->getMessage() . ' | Trace: ' . $e->getTraceAsString());
            return response()->json([
                'answer' => "⚠️ An error occurred: " . $e->getMessage()
            ], 200);
        }
    }

    /**
     * Drug interaction check endpoint.
     */
    public function checkInteractions(Request $request)
    {
        $request->validate([
            'new_drug'       => 'required|string|max:200',
            'existing_drugs' => 'nullable|array',
            'existing_drugs.*' => 'string|max:200',
        ]);

        try {
            $result = $this->ai->checkDrugInteractionsWithContext(
                $request->input('new_drug'),
                $request->input('existing_drugs', [])
            );

            $lowerResult = strtolower($result);
            $severity = 'none';
            if (str_contains($lowerResult, 'major') || str_contains($lowerResult, 'severe')) $severity = 'major';
            elseif (str_contains($lowerResult, 'moderate')) $severity = 'moderate';
            elseif (str_contains($lowerResult, 'minor')) $severity = 'minor';

            return response()->json(['severity' => $severity, 'message' => $result]);
        } catch (\Exception $e) {
            Log::error('Drug Interaction Error: ' . $e->getMessage());
            return response()->json(['severity' => 'unknown', 'message' => 'Check unavailable.']);
        }
    }

    /**
     * AI Diagnosis suggestion endpoint.
     */
    public function diagnose(Request $request)
    {
        $request->validate([
            'chief_complaint' => 'required|string|max:500',
            'age' => 'required|integer|min:0|max:150',
            'gender' => 'required|string|max:20',
            'vitals' => 'nullable|array',
        ]);

        try {
            $result = $this->ai->suggestDiagnoses(
                $request->input('chief_complaint'),
                $request->input('vitals', []),
                $request->integer('age'),
                $request->input('gender')
            );
            return response()->json(['suggestions' => $result]);
        } catch (\Exception $e) {
            Log::error('AI Diagnose Error: ' . $e->getMessage());
            return response()->json(['suggestions' => 'Diagnosis assistant unavailable.']);
        }
    }

    /**
     * Handle file uploads for AI Assistant (Images, PDFs, Docs).
     * Maximum size: 5MB.
     */
    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:5120|mimes:jpg,jpeg,png,pdf,doc,docx,txt',
            'patient_id' => 'nullable|integer|exists:patients,id',
        ]);

        try {
            $file = $request->file('file');
            $originalName = $file->getClientOriginalName();
            $extension = $file->getClientOriginalExtension();
            $fileName = Str::uuid() . '.' . $extension;
            
            // Store in public disk so it can be referenced if needed
            $path = $file->storeAs('ai_chat_uploads', $fileName, 'public');

            // Log upload event
            $user = Auth::user();
            Log::info("AI_FILE_UPLOAD: User #{$user->id} uploaded {$originalName} ({$path})");

            // Persistence: Save file message
            $conversation = AiChatConversation::firstOrCreate([
                'user_id' => $user->id,
                'patient_id' => $request->input('patient_id'),
            ]);

            AiChatMessage::create([
                'ai_chat_conversation_id' => $conversation->id,
                'sender_type' => 'user',
                'body' => "[FILE UPLOADED: {$originalName}]",
                'file_path' => $path,
                'file_name' => $originalName
            ]);

            return response()->json([
                'success' => true,
                'file_name' => $originalName,
                'file_path' => Storage::disk('public')->url($path),
                'file_type' => $extension,
                'message' => 'File uploaded successfully and shared with AI assistant.'
            ]);
        } catch (\Exception $e) {
            Log::error('AI File Upload Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Upload failed: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Fetch AI chat history for a user/patient context.
     */
    public function getHistory(Request $request)
    {
        $patientId = $request->input('patient_id');
        $user = Auth::user();

        $conversation = AiChatConversation::where('user_id', $user->id)
            ->where('patient_id', $patientId)
            ->with('messages')
            ->first();

        if (!$conversation) return response()->json(['messages' => []]);

        return response()->json([
            'messages' => $conversation->messages->map(function ($m) {
                return [
                    'role' => $m->sender_type,
                    'text' => $m->body,
                    'file' => $m->file_path ? [
                        'name' => $m->file_name,
                        'path' => Storage::disk('public')->url($m->file_path),
                    ] : null,
                    'created_at' => $m->created_at->toISOString(),
                ];
            })
        ]);
    }

    /**
     * Clear AI chat history.
     */
    public function clearHistory(Request $request)
    {
        $patientId = $request->input('patient_id');
        $user = Auth::user();

        AiChatConversation::where('user_id', $user->id)
            ->where('patient_id', $patientId)
            ->delete();

        return response()->json(['success' => true]);
    }
}
