<?php

namespace App\Services;

use OpenAI\Laravel\Facades\OpenAI;
use Illuminate\Support\Str;
use App\Models\Clinic;
use App\Models\Appointment;
use Carbon\Carbon;

class AiAssistant
{
    /**
     * Explain a medical term or lab result.
     */
    public function explainMedicalTerm(string $term, string $context = 'general')
    {
        $safeTerm = $this->sanitize($term);

        $prompt = "Explain the medical term '{$safeTerm}' in simple language suitable for a patient. Context: {$context}. Keep it under 50 words.";

        return $this->askAi($prompt);
    }

    /**
     * Generate a shift summary from anonymous stats.
     */
    public function generateShiftSummary(array $stats)
    {
        // Stats should be: ['admissions' => 5, 'critical_alerts' => 2, ...]
        // No PII allowed here.
        $json = json_encode($stats);

        $prompt = "Generate a professional shift handover summary based on these statistics: {$json}. Highlight critical areas.";

        return $this->askAi($prompt);
    }

    /**
     * Check for drug interactions (Generic names only).
     */
    public function checkDrugInteractions(array $drugNames)
    {
        $safeDrugs = array_map([$this, 'sanitize'], $drugNames);
        $list = implode(', ', $safeDrugs);

        $prompt = "Check for major drug interactions between: {$list}. return 'None' if safe, or a brief warning if not.";

        return $this->askAi($prompt);
    }

    /**
     * Get Clinic Status Summary for Context
     */
    public function getClinicContext($user)
    {
        // If user is assigned to a clinic, fetch queue stats
        $clinic = $user->clinics()->first();
        if (!$clinic) return "User is not assigned to a specific clinic.";

        $pending = Appointment::where('clinic_id', $clinic->id)
            ->whereDate('appointment_time', Carbon::today())
            ->where('status', 'Scheduled')
            ->count();

        $completed = Appointment::where('clinic_id', $clinic->id)
            ->whereDate('appointment_time', Carbon::today())
            ->where('status', 'Completed')
            ->count();

        return "Current Clinic Status for {$clinic->name}: {$pending} patients waiting, {$completed} completed today.";
    }

    /**
     * Sanitize input to remove Potential PII.
     * Removes: Phone numbers, Emails, UHID-like patterns.
     */
    public function sanitize(string $input): string
    {
        // 1. Remove Phone Numbers (Generic loose match)
        $input = preg_replace('/\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}/', '[REDACTED_PHONE]', $input);

        // 2. Remove Emails
        $input = preg_replace('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', '[REDACTED_EMAIL]', $input);

        // 3. Remove UHID patterns (assuming format like P-2024-001)
        $input = preg_replace('/\b[A-Z]{1,2}-\d{4}-\d+\b/', '[REDACTED_ID]', $input);

        // 4. Remove Names (Harder, but we can try to strip capitalized words that aren't at start of sentence)
        // For safety, we rely on the caller to NOT send names. This method is a safety net.

        return $input;
    }

    private function askAi(string $prompt, $systemContext = null)
    {
        try {
            $messages = [
                ['role' => 'system', 'content' => 'You are a helpful medical assistant AI. You do not have access to patient records. You answer general medical questions and help with administrative summaries.'],
            ];

            if ($systemContext) {
                $messages[] = ['role' => 'system', 'content' => "Current Context: " . $systemContext];
            }

            $messages[] = ['role' => 'user', 'content' => $prompt];

            $result = OpenAI::chat()->create([
                'model' => 'gpt-3.5-turbo',
                'messages' => $messages,
            ]);

            return $result->choices[0]->message->content;
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('AI Error: ' . $e->getMessage());
            return "AI Service Unavailable.";
        }
    }

    /**
     * Public wrapper for general queries with context awareness
     */
    public function answerQuery($query, $user)
    {
        $safeQuery = $this->sanitize($query);
        $context = $this->getClinicContext($user);
        return $this->askAi($safeQuery, $context);
    }
}
