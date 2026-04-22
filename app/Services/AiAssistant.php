<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Bill;
use App\Models\Clinic;
use App\Models\InventoryItem;
use App\Models\LabInventoryItem;
use App\Models\LabResult;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiAssistant
{
    private ?int $activePatientId = null;

    // ===================================================================
    //  1. GENERAL MEDICAL AI
    // ===================================================================

    public function explainMedicalTerm(string $term, string $context = 'general')
    {
        return $this->askAi("Explain the medical term '{$this->sanitize($term)}' in simple language. Context: {$context}. Keep it under 50 words.");
    }

    public function checkDrugInteractions(array $drugNames)
    {
        $list = implode(', ', array_map([$this, 'sanitize'], $drugNames));
        return $this->askAi("Check for major drug interactions between: {$list}. Return 'None' if safe, or a brief warning if not.");
    }

    public function checkDrugInteractionsWithContext(string $newDrug, array $existingDrugs): string
    {
        $safeNew = $this->sanitize($newDrug);
        $safeExisting = array_map([$this, 'sanitize'], $existingDrugs);
        $existingList = implode(', ', $safeExisting);

        $prompt = empty($safeExisting)
            ? "Is there any known major interaction or contraindication for: {$safeNew}? Reply with severity and brief reason."
            : "A patient is currently on: {$existingList}. New drug '{$safeNew}' prescribed. List clinically significant interactions with severity.";

        return $this->askAi($prompt);
    }

    public function suggestDiagnoses(string $chiefComplaint, array $vitals, int $ageYears, string $gender): string
    {
        $vitalsText = collect($vitals)->map(fn($v, $k) => "{$k}: {$v}")->implode(', ');
        return $this->askAi("Patient (no PII): Age {$ageYears}y, Gender: {$gender}. Complaint: '{$this->sanitize($chiefComplaint)}'. Vitals: {$vitalsText}. Top 3 differentials with ICD-10 codes.");
    }

    // ===================================================================
    //  2. PATIENT CONTEXT TOOLS (UHID only — zero PII to LLM)
    // ===================================================================

    /**
     * Anonymized patient summary. Returns raw context string (no AI call).
     */
    public function getPatientContext(int $patientId): string
    {
        try {
            $patient = Patient::find($patientId);
            if (!$patient) return "No patient found with UHID #{$patientId}.";

            $ageYears = $patient->age_value;
            $ageGroup = $ageYears !== null
                ? ($ageYears < 2 ? 'Infant' : ($ageYears < 12 ? 'Child' : ($ageYears < 18 ? 'Adolescent' : ($ageYears < 65 ? 'Adult' : 'Elderly'))))
                : 'Unknown';
            $gender = $patient->gender ?? 'Unknown';

            // Active medications
            $activeMeds = [];
            try {
                $activeMeds = OrderItem::whereHas('order', fn($q) => $q->where('patient_id', $patientId))
                    ->whereIn('status', ['Dispensed', 'Active', 'Pending'])
                    ->with('service:id,name')
                    ->get()
                    ->pluck('service.name')
                    ->filter()->unique()->values()->toArray();
            } catch (\Exception $e) { /* silent */ }

            // Recent diagnoses
            $diagnoses = [];
            try {
                $diagnoses = DB::table('clinical_notes')
                    ->where('patient_id', $patientId)
                    ->whereNotNull('diagnosis')
                    ->latest()
                    ->limit(5)
                    ->pluck('diagnosis')
                    ->filter()->toArray();
            } catch (\Exception $e) { /* silent */ }

            // Allergies
            $allergies = is_array($patient->allergies) ? $patient->allergies : [];
            $allergyText = !empty($allergies) ? implode(', ', array_column($allergies, 'name', null) ?: $allergies) : 'None known';

            // Admission status
            $admissionText = 'Not admitted';
            try {
                $admission = $patient->currentAdmission;
                if ($admission) {
                    $wardName = $admission->bed?->ward?->name ?? 'N/A';
                    $admissionText = "Currently admitted (Ward: {$wardName})";
                }
            } catch (\Exception $e) { /* silent */ }

            return "[UHID #{$patientId}] Age group: {$ageGroup}, Gender: {$gender}. "
                . "Allergies: {$allergyText}. "
                . "Active medications: " . (empty($activeMeds) ? 'None' : implode(', ', $activeMeds)) . ". "
                . "Recent diagnoses: " . (empty($diagnoses) ? 'None' : implode('; ', $diagnoses)) . ". "
                . "Status: {$admissionText}.";
        } catch (\Exception $e) {
            Log::error("AI getPatientContext error: " . $e->getMessage());
            return "UHID #{$patientId}: Unable to fetch full context. Basic record exists.";
        }
    }

    /**
     * Upcoming appointments — direct data, no AI call needed.
     */
    public function getPatientAppointments(int $patientId): string
    {
        try {
            $appointments = Appointment::where('patient_id', $patientId)
                ->where('appointment_time', '>=', now())
                ->with('clinic:id,name')
                ->orderBy('appointment_time')
                ->limit(5)
                ->get();

            if ($appointments->isEmpty()) return "UHID #{$patientId}: No upcoming appointments.";

            $lines = $appointments->map(function ($a) {
                $clinic = $a->clinic->name ?? 'General';
                $time = Carbon::parse($a->appointment_time)->format('d M Y h:i A');
                return "- {$clinic}: {$time} (Status: {$a->status})";
            })->implode("\n");

            return "UHID #{$patientId} upcoming appointments:\n{$lines}";
        } catch (\Exception $e) {
            Log::error("AI getPatientAppointments error: " . $e->getMessage());
            return "Unable to retrieve appointment data for UHID #{$patientId}.";
        }
    }

    /**
     * Recent lab results — direct data, no AI call needed.
     */
    public function getPatientLabSummary(int $patientId): string
    {
        try {
            $results = LabResult::whereHas('orderItem.order', fn($q) => $q->where('patient_id', $patientId))
                ->with('test:id,name')
                ->whereNotNull('verified_at')
                ->latest()
                ->limit(20)
                ->get();

            if ($results->isEmpty()) return "UHID #{$patientId}: No verified lab results.";

            $lines = $results->map(function ($r) {
                $testName = $r->test->name ?? 'Unknown Test';
                $flag = ($r->flag && $r->flag !== 'Normal') ? " [{$r->flag}]" : '';
                return "- {$testName}: {$r->result_value} {$r->units}{$flag} (Ref: {$r->reference_range})";
            })->implode("\n");

            return "UHID #{$patientId} recent lab results:\n{$lines}";
        } catch (\Exception $e) {
            Log::error("AI getPatientLabSummary error: " . $e->getMessage());
            return "Unable to retrieve lab data for UHID #{$patientId}.";
        }
    }

    /**
     * Drug suggestion with interaction check.
     */
    public function getDrugSuggestions(int $patientId, string $diagnosis): string
    {
        try {
            $currentMeds = [];
            try {
                $currentMeds = OrderItem::whereHas('order', fn($q) => $q->where('patient_id', $patientId))
                    ->whereIn('status', ['Dispensed', 'Active', 'Pending'])
                    ->with('service:id,name')
                    ->get()
                    ->pluck('service.name')
                    ->filter()->unique()->values()->toArray();
            } catch (\Exception $e) { /* silent */ }

            $patient = Patient::find($patientId);
            $ageGroup = 'Unknown';
            if ($patient && $patient->age_value !== null) {
                $ageGroup = $patient->age_value < 12 ? 'Child' : ($patient->age_value < 65 ? 'Adult' : 'Elderly');
            }

            $allergies = [];
            if ($patient && is_array($patient->allergies)) {
                $allergies = array_column($patient->allergies, 'name', null) ?: $patient->allergies;
            }

            $prompt = "Patient (UHID #{$patientId}, {$ageGroup}) diagnosed with: {$this->sanitize($diagnosis)}. "
                . "Current medications: " . (empty($currentMeds) ? 'None' : implode(', ', $currentMeds)) . ". "
                . "Known allergies: " . (empty($allergies) ? 'None' : implode(', ', $allergies)) . ". "
                . "Suggest appropriate medications. Check for interactions and allergy conflicts. "
                . "Format: Drug name, dose, frequency, any warnings.";

            return $this->askAi($prompt);
        } catch (\Exception $e) {
            Log::error("AI getDrugSuggestions error: " . $e->getMessage());
            return "Drug suggestion service temporarily unavailable. Error: " . $e->getMessage();
        }
    }

    // ===================================================================
    //  3. SYSTEM DATA TOOLS (no patient data)
    // ===================================================================

    public function getInventoryStatus(string $department = 'all'): string
    {
        try {
            $context = '';

            // Lab inventory
            if (in_array(strtolower($department), ['all', 'laboratory', 'lab'])) {
                try {
                    $labItems = LabInventoryItem::all();
                    $lowStock = $labItems->filter(fn($i) => $i->quantity_in_stock <= ($i->reorder_level ?? 10));
                    $context .= "**Lab Inventory:** {$labItems->count()} items, {$lowStock->count()} low stock. ";
                    if ($lowStock->count() > 0) {
                        $context .= "Low: " . $lowStock->take(5)->pluck('name')->implode(', ') . ". ";
                    }
                } catch (\Exception $e) { $context .= "Lab inventory: unavailable. "; }
            }

            // Pharmacy inventory
            if (in_array(strtolower($department), ['all', 'pharmacy'])) {
                try {
                    $pharmaItems = InventoryItem::whereHas('service', fn($q) => $q->where('department', 'Pharmacy'))->get();
                    $lowStock = $pharmaItems->filter(fn($i) => $i->quantity_in_stock <= ($i->reorder_level ?? 10));
                    $expiring = $pharmaItems->filter(fn($i) => $i->expiry_date && $i->expiry_date->isBefore(now()->addDays(30)));
                    $context .= "**Pharmacy:** {$pharmaItems->count()} items, {$lowStock->count()} low stock, {$expiring->count()} expiring soon. ";
                } catch (\Exception $e) { $context .= "Pharmacy inventory: unavailable. "; }
            }

            return empty($context) ? "No inventory data available." : $context;
        } catch (\Exception $e) {
            return "Inventory service error: " . $e->getMessage();
        }
    }

    public function getServiceCatalog(string $filter = ''): string
    {
        try {
            $query = Service::query();
            if ($filter) {
                $safe = $this->sanitize($filter);
                $query->where(function($q) use ($safe) {
                    $q->where('name', 'like', "%{$safe}%")
                      ->orWhere('category', 'like', "%{$safe}%")
                      ->orWhere('department', 'like', "%{$safe}%");
                });
            }

            $services = $query->select('name', 'category', 'department', 'price', 'status')
                ->orderBy('department')->limit(20)->get();

            if ($services->isEmpty()) return "No services found" . ($filter ? " matching '{$filter}'." : ".");

            $lines = $services->map(fn($s) => "- {$s->name} ({$s->department}/{$s->category}) — Price: {$s->price} — {$s->status}")->implode("\n");
            $total = Service::count();
            $active = Service::where('status', 'Active')->count();

            return "Services ({$active}/{$total} active):\n{$lines}";
        } catch (\Exception $e) {
            return "Service catalog error: " . $e->getMessage();
        }
    }

    // ===================================================================
    //  4. AVAILABILITY TOOLS (for patients and doctors)
    // ===================================================================

    /**
     * Check doctor/clinic availability for a patient inquiry.
     */
    public function checkAvailability(string $query): string
    {
        try {
            $safe = strtolower($this->sanitize($query));
            $context = '';

            // Search clinics
            $clinics = Clinic::where('name', 'like', "%{$safe}%")->get();
            if ($clinics->isNotEmpty()) {
                foreach ($clinics->take(3) as $clinic) {
                    $todaySlots = Appointment::where('clinic_id', $clinic->id)
                        ->whereDate('appointment_time', Carbon::today())
                        ->count();
                    $doctorNames = $clinic->users()->pluck('name')->implode(', ') ?: 'N/A';
                    $context .= "**{$clinic->name}:** {$todaySlots} appointments today. Doctors: {$doctorNames}.\n";
                }
            }

            // Search doctors
            $doctors = User::where('role', 'Doctor')
                ->where('name', 'like', "%{$safe}%")
                ->limit(5)->get();
            if ($doctors->isNotEmpty()) {
                foreach ($doctors as $doc) {
                    $todayAppts = Appointment::whereHas('clinic.users', fn($q) => $q->where('users.id', $doc->id))
                        ->whereDate('appointment_time', Carbon::today())
                        ->count();
                    $context .= "**Dr. {$doc->name}:** {$todayAppts} appointments today. Department: {$doc->department}.\n";
                }
            }

            // Search services/tests
            $services = Service::where('name', 'like', "%{$safe}%")
                ->where('status', 'Active')
                ->limit(5)->get();
            if ($services->isNotEmpty()) {
                $context .= "**Available tests/services:**\n";
                foreach ($services as $s) {
                    $context .= "- {$s->name} ({$s->department}) — Price: {$s->price}\n";
                }
            }

            return $context ?: "No results found for '{$query}'.";
        } catch (\Exception $e) {
            return "Availability check error: " . $e->getMessage();
        }
    }

    /**
     * Create an appointment request via AI.
     */
    public function createAppointmentRequest(int $patientId, string $request, $requestedBy): string
    {
        try {
            $patient = Patient::find($patientId);
            if (!$patient) return "Patient UHID #{$patientId} not found.";

            // Try to extract clinic from the request
            $clinic = Clinic::where('name', 'like', "%{$this->sanitize($request)}%")->first();

            // Create a pending appointment request
            $appointment = Appointment::create([
                'patient_id' => $patientId,
                'clinic_id' => $clinic?->id,
                'appointment_time' => now()->addDay()->setHour(9), // Default to next day 9 AM
                'status' => 'Requested',
                'notes' => "AI-assisted request by {$requestedBy->name}: " . $this->sanitize($request),
                'requested_by' => $requestedBy->id,
            ]);

            $clinicName = $clinic ? $clinic->name : 'to be assigned';

            // Notify patient via internal messaging
            try {
                $patientUser = User::where('role', 'Patient')
                    ->whereHas('patient', fn($q) => $q->where('id', $patientId))
                    ->first();
                // Notification will be sent by the controller
            } catch (\Exception $e) { /* silent */ }

            return "✅ Appointment request created for UHID #{$patientId}.\n"
                . "- Clinic: {$clinicName}\n"
                . "- Status: Pending Reception approval\n"
                . "- Request: {$this->sanitize($request)}\n"
                . "The reception team will review and confirm this appointment.";
        } catch (\Exception $e) {
            Log::error("AI appointment request error: " . $e->getMessage());
            return "Failed to create appointment request: " . $e->getMessage();
        }
    }

    // ===================================================================
    //  5. MANAGEMENT INSIGHTS (Admin Only)
    // ===================================================================

    public function getManagementInsights(): string
    {
        try {
            $today = Carbon::today();
            $weekAgo = Carbon::today()->subDays(7);

            $todayRevenue = Bill::where('status', 'Paid')->whereDate('updated_at', $today)->sum('total_amount');
            $weekRevenue = Bill::where('status', 'Paid')->where('updated_at', '>=', $weekAgo)->sum('total_amount');
            $todayAppts = Appointment::whereDate('appointment_time', $today)->count();
            $completedAppts = Appointment::whereDate('appointment_time', $today)->where('status', 'Completed')->count();
            $totalBeds = DB::table('beds')->count();
            $occupiedBeds = DB::table('beds')->where('status', 'Occupied')->count();
            $occupancyPct = $totalBeds > 0 ? round(($occupiedBeds / $totalBeds) * 100) : 0;
            $staffCount = User::whereNotIn('role', ['patient', 'Patient'])->count();
            $pendingBills = Bill::where('status', 'Unpaid')->count();
            $pendingAmount = Bill::where('status', 'Unpaid')->sum('total_amount');

            return "=== HMS Dashboard ===\n"
                . "Revenue Today: {$todayRevenue} | Week: {$weekRevenue}\n"
                . "Appointments: {$completedAppts}/{$todayAppts} completed\n"
                . "Beds: {$occupiedBeds}/{$totalBeds} occupied ({$occupancyPct}%)\n"
                . "Staff: {$staffCount}\n"
                . "Pending Bills: {$pendingBills} (Amount: {$pendingAmount})";
        } catch (\Exception $e) {
            return "Management data error: " . $e->getMessage();
        }
    }

    // ===================================================================
    //  6. QUERY ROUTERS
    // ===================================================================

    public function getClinicContext($user)
    {
        try {
            $clinic = $user->clinics()->first();
            if (!$clinic) return "User is not assigned to a specific clinic.";
            $pending = Appointment::where('clinic_id', $clinic->id)
                ->whereDate('appointment_time', Carbon::today())->where('status', 'Scheduled')->count();
            $completed = Appointment::where('clinic_id', $clinic->id)
                ->whereDate('appointment_time', Carbon::today())->where('status', 'Completed')->count();
            return "Clinic ({$clinic->name}): {$pending} waiting, {$completed} completed today.";
        } catch (\Exception $e) {
            return '';
        }
    }

    public function answerQuery($query, $user, $model = 'deepseek-chat')
    {
        $context = $this->getClinicContext($user);
        return $this->askAi($this->sanitize($query), $context, $model);
    }

    public function answerWithPatientContext(string $query, int $patientId, $user, string $model = 'deepseek-chat'): string
    {
        $this->activePatientId = $patientId;
        $patientCtx = $this->getPatientContext($patientId);
        $clinicCtx = $this->getClinicContext($user);
        
        $tools = $this->getAvailableTools();
        return $this->askAi($this->sanitize($query), "{$patientCtx}\n{$clinicCtx}\nIf the user wants an appointment, ALWAYS use check_doctor_availability first.", $model, $tools);
    }

    public function answerManagementQuery(string $query, $user, string $model = 'deepseek-chat'): string
    {
        $insights = $this->getManagementInsights();
        $mgmtPrompt = "You are a Hospital Management Consultant AI. Analyze these metrics and answer the admin's question with actionable suggestions.\n\n{$insights}";
        return $this->askAi($this->sanitize($query), $mgmtPrompt, $model);
    }

    /**
     * Patient availability query — uses data + AI for natural response.
     */
    public function answerAvailabilityQuery(string $query, string $model = 'deepseek-chat'): string
    {
        $availData = $this->checkAvailability($query);
        return $this->askAi(
            $this->sanitize($query),
            "You are helping a patient find available doctors, clinics, or tests. Use this data:\n{$availData}",
            $model
        );
    }

    // ===================================================================
    //  7. PROFILE SUMMARY
    // ===================================================================

    public function generateDoctorSummary(User $doctor): string
    {
        $stats = "Speciality: " . ($doctor->speciality ?? 'General') . ". "
               . "Experience: " . ($doctor->experience_years ?? 0) . " years. "
               . "Qualifications: " . ($doctor->qualifications ?? 'Not specified') . ". "
               . "Bio: " . ($doctor->bio ?? 'Not specified') . ".";
               
        $prompt = "You are an expert medical profile writer. Write a highly professional, patient-friendly, and warm 2-3 paragraph biography for Dr. {$doctor->name} based on these facts: {$stats}. Exclude placeholder phrases and just return the biography text itself.";
        
        return $this->askAi($prompt, "You write premium hospital doctor profiles.");
    }

    /**
     * Generate a clinical narrative conclusion from patient lab results.
     */
    public function generateNarrativeConclusion(int $patientId): string
    {
        $context = $this->getPatientContext($patientId);
        $labs = $this->getPatientLabSummary($patientId);

        $prompt = "You are a senior clinical consultant. Provide a highly professional medical summary for patient (UHID #{$patientId}).\n\n"
                . "Context: {$context}\n\n"
                . "Lab Results:\n{$labs}\n\n"
                . "STRICT FORMATTING RULES:\n"
                . "1. Organize into these categories: ## CLINICAL STATUS, ## LABORATORY INSIGHTS, ## RISK ASSESSMENT, ## NEXT STEPS.\n"
                . "2. For any abnormal, critical, or high-risk finding, wrap that specific text in [WARN: ...].\n"
                . "3. Use a formal, objective tone. Use justified, clear paragraphs for each category.\n"
                . "4. Ensure that identifying clinicians see a concise but comprehensive view.";

        return $this->askAi($prompt, "Senior Medical Consultant Narrative Engine");
    }

    // ===================================================================
    //  8. UHID-TO-NAME TRANSLATION (post-process, never sent to AI)
    // ===================================================================

    /**
     * Replace UHID references in AI response with patient name.
     * This runs AFTER AI response — the AI never sees the name.
     */
    public static function translateUhidToName(string $text, ?int $knownPatientId = null): string
    {
        // Replace known patient UHID
        if ($knownPatientId) {
            $patient = Patient::find($knownPatientId);
            if ($patient) {
                $name = $patient->first_name; // Use first name for a warmer response or full name for professional
                $text = str_ireplace("UHID #{$knownPatientId}", "[PATIENT:{$name}]", $text);
            }
        }

        // Replace any other UHID patterns in the text (e.g., in lists of other patients)
        $text = preg_replace_callback('/UHID #(\d+)/i', function($matches) use ($knownPatientId) {
            $id = (int)$matches[1];
            if ($id === $knownPatientId) return $matches[0]; // Already handled or same
            $patient = Patient::find($id);
            return $patient ? "[PATIENT:{$patient->first_name}]" : $matches[0];
        }, $text);

        return $text;
    }

    // ===================================================================
    //  8. SECURITY & INFRASTRUCTURE
    // ===================================================================

    public function sanitize(string $input, ?Patient $patient = null): string
    {
        // 1. Known Patient Name Redaction
        if ($patient) {
            $names = array_filter([
                $patient->first_name,
                $patient->last_name,
                $patient->full_name,
                $patient->middle_name
            ]);
            
            // Sort by length descending to avoid partial matches (e.g., "Mustafa Al-Sari" before "Mustafa")
            usort($names, fn($a, $b) => strlen($b) - strlen($a));
            
            foreach ($names as $name) {
                if (strlen($name) < 3) continue; // Skip very short names to avoid false positives
                $input = str_ireplace($name, "UHID #{$patient->id}", $input);
            }
        }

        // 2. Generic PII Redaction
        $input = preg_replace('/\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}/', '[REDACTED_PHONE]', $input);
        $input = preg_replace('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', '[REDACTED_EMAIL]', $input);
        $input = preg_replace('/\b[A-Z]{1,2}-\d{4}-\d+\b/', '[REDACTED_ID]', $input);
        $input = preg_replace('/\b\d{10,}\b/', '[REDACTED_NATIONAL_ID]', $input);
        
        return $input;
    }

    public function checkRateLimit($user): bool
    {
        $key = "ai_limit_" . $user->id;
        $count = Cache::get($key, 0);
        if ($count >= 30) return false;
        Cache::put($key, $count + 1, now()->addHour());
        return true;
    }

    private function askAi(string $prompt, $systemContext = null, $model = 'deepseek-chat', array $tools = [])
    {
        try {
            $systemPrompt = "You are an advanced medical clinical AI assistant. "
                . "CRITICAL SECURITY: You NEVER have access to patient names, phone numbers, or addresses. "
                . "You strictly operate on anonymized UHID data. "
                . "MEDICAL SAFETY: For serious diagnoses, ALWAYS advise the user to contact their doctor immediately. "
                . "IMPORTANT: If the user requests to book an appointment, YOU MUST mathematically and contextually deduce their intent, and autonomously utilize your tools to verify availability and formally book the appointment. NEVER tell the user to 'call reception' if you can book it automatically.";

            $messages = [['role' => 'system', 'content' => $systemPrompt]];
            if ($systemContext) {
                $messages[] = ['role' => 'system', 'content' => "Context: " . $systemContext];
            }
            $messages[] = ['role' => 'user', 'content' => $prompt];

            $apiKey = config('services.deepseek.api_key');
            if (!$apiKey) return "⚠️ AI Service not configured. Please set DEEPSEEK_API_KEY in your .env file.";

            $maxTurns = 5;
            $turns = 0;

            while ($turns < $maxTurns) {
                $turns++;
                $payload = [
                    'model' => $model,
                    'messages' => $messages,
                ];

                if (!empty($tools)) {
                    $payload['tools'] = $tools;
                }

                $response = Http::withToken($apiKey)->timeout(90)
                    ->post('https://api.deepseek.com/chat/completions', $payload);

                if ($response->successful()) {
                    $responseData = $response->json();
                    $message = $responseData['choices'][0]['message'] ?? null;
                    
                    if (!$message) return "No response generated.";

                    // If it's a standard message without tool calls, return the final result
                    if (empty($message['tool_calls'])) {
                        return $message['content'] ?? (count($messages) > 3 ? "Action completed successfully." : "No text generated.");
                    }

                    // Otherwise, handle tool calls
                    $messages[] = $message;

                    foreach ($message['tool_calls'] as $toolCall) {
                        if ($toolCall['type'] !== 'function') continue;

                        $toolName = $toolCall['function']['name'];
                        $toolArgs = json_decode($toolCall['function']['arguments'], true) ?? [];
                        
                        $toolResult = $this->executeTool($toolName, $toolArgs);

                        // Append the tool result back to message history
                        $messages[] = [
                            'role' => 'tool',
                            'tool_call_id' => $toolCall['id'],
                            'name' => $toolName,
                            'content' => (string) $toolResult,
                        ];
                    }
                } else {
                    Log::error('DeepSeek Status Error: ' . $response->body());
                    if ($response->status() === 402) return "⚠️ AI Service: Insufficient balance. Contact admin.";
                    return "⚠️ AI Service Error: " . $response->json('error.message', 'Unknown Error');
                }
            }

            return "⚠️ I required too many steps to complete this request. Please review the chat and try again.";

        } catch (\Exception $e) {
            Log::error('AI Error: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return "⚠️ AI Service temporarily unavailable: " . $e->getMessage();
        }
    }

    // ===================================================================
    //  9. AI TOOLS ENGINE (AUTONOMOUS TASK EXECUTION)
    // ===================================================================

    private function getAvailableTools(): array
    {
        return [
            [
                'type' => 'function',
                'function' => [
                    'name' => 'check_doctor_availability',
                    'description' => 'Check if any doctor (by specialty or name) has an available time slot on a given date. ALWAYS do this before confirming an appointment booking with the patient.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'date' => ['type' => 'string', 'description' => 'Date to check in YYYY-MM-DD format. If user says tomorrow, calculate the correct date.'],
                            'doctor_name' => ['type' => 'string', 'description' => 'Specific doctor name, if requested.'],
                            'speciality' => ['type' => 'string', 'description' => 'Doctor speciality (e.g., Cardiology, General), if requested.']
                        ]
                    ]
                ]
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'book_appointment',
                    'description' => 'Officially book an appointment for the current patient. Only call this AFTER confirming availability with check_doctor_availability.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'doctor_id' => ['type' => 'integer', 'description' => 'The exact ID of the doctor.'],
                            'date' => ['type' => 'string', 'description' => 'Date in YYYY-MM-DD format.'],
                            'time' => ['type' => 'string', 'description' => 'Time in HH:MM:SS format (e.g., 09:00:00).'],
                        ],
                        'required' => ['doctor_id', 'date', 'time']
                    ]
                ]
            ]
        ];
    }

    private function executeTool(string $name, array $args): string
    {
        try {
            return match ($name) {
                'check_doctor_availability' => $this->toolCheckAvailability($args['date'] ?? null, $args['doctor_name'] ?? null, $args['speciality'] ?? null),
                'book_appointment' => $this->toolBookAppointment($args['doctor_id'] ?? null, $args['date'] ?? null, $args['time'] ?? null),
                default => "Error: Unknown tool {$name}"
            };
        } catch (\Exception $e) {
            return "Execution failed: " . $e->getMessage();
        }
    }

    private function toolCheckAvailability(?string $date, ?string $doctorName, ?string $speciality): string
    {
        try {
            $date = $date ?: Carbon::today()->addDay()->toDateString();
            $query = User::where('role', 'Doctor');
            
            if ($doctorName) {
                $query->where('name', 'like', "%{$doctorName}%");
            }
            if ($speciality) {
                $query->where(function($q) use ($speciality) {
                    $q->where('department', 'like', "%{$speciality}%")
                      ->orWhere('speciality', 'like', "%{$speciality}%");
                });
            }

            $doctors = $query->limit(5)->get();
            if ($doctors->isEmpty()) {
                return "System output: No doctors found matching criteria on {$date}. Tell user to try another date or specialty.";
            }

            $result = "System Database Output - Availability on {$date}:\n";
            foreach ($doctors as $doc) {
                $appts = Appointment::where('clinician_id', $doc->id)->whereDate('appointment_time', $date)->count();
                $availableSlots = max(0, 16 - $appts);
                
                $result .= "- Dr. {$doc->name} (Doctor ID: {$doc->id}, Department: " . ($doc->department ?? 'General') . "): {$availableSlots} open slots.\n";
                if ($availableSlots > 0) {
                    $result .= "  -> Bookable Times: 09:00:00, 10:30:00, 13:00:00, 14:30:00 (Choose any logical half-hour slot during business hours).\n";
                }
            }
            return $result;
        } catch (\Exception $e) {
            return "Internal tool error: " . $e->getMessage();
        }
    }

    private function toolBookAppointment(?int $doctorId, ?string $date, ?string $time): string
    {
        if (!$this->activePatientId) return "System Error: Missing active patient linking. Inform user a technical error occurred.";
        if (!$doctorId || !$date || !$time) return "System Error: Missing required parameters (doctor_id, date, time).";

        try {
            $doctor = User::find($doctorId);
            if (!$doctor || strtolower($doctor->role) !== 'doctor') return "System Error: Invalid doctor ID.";

            $datetimeStr = "{$date} " . (strlen($time) === 5 ? "{$time}:00" : $time);
            $datetime = Carbon::parse($datetimeStr);
            if ($datetime->isPast()) return "System Error: Cannot book appointments in the past.";

            $conflict = Appointment::where('clinician_id', $doctorId)
                        ->where('appointment_time', $datetime)
                        ->exists();
            if ($conflict) return "System Error: Slot {$time} is booked. Pick another time.";

            $clinicLink = \Illuminate\Support\Facades\DB::table('clinic_user')->where('user_id', $doctorId)->first();
            $clinicId = $clinicLink ? $clinicLink->clinic_id : null;

            Appointment::create([
                'patient_id' => $this->activePatientId,
                'clinician_id' => $doctorId,
                'clinic_id' => $clinicId,
                'appointment_time' => $datetime,
                'status' => 'Requested',
                'notes' => "Autonomous AI Request via DeepSeek API",
            ]);

            return "SUCCESS! Appointment automatically inserted via Database. Reply warmly to the patient confirming their appointment with Dr. {$doctor->name} at {$datetime->format('h:i A')} on {$datetime->format('M d, Y')}. Ensure your response is friendly and final.";
        } catch (\Exception $e) {
            return "Database insertion failed: " . $e->getMessage();
        }
    }
}
