<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiService
{
    protected string $apiKey;
    protected string $baseUrl;

    public function __construct()
    {
        $this->apiKey = env('DEEPSEEK_API_KEY');
        // DeepSeek uses OpenAI compatible endpoints
        $this->baseUrl = 'https://api.deepseek.com/v1'; 
    }

    /**
     * Evaluate drug interactions between multiple medications.
     */
    public function checkDrugInteraction(array $drugNames): string
    {
        $drugsStr = implode(', ', $drugNames);
        $messages = [
            [
                'role' => 'system',
                'content' => "You are an authoritative clinical pharmacology AI assigned to a Pharmacy Management System. Your strict job is to evaluate potential drug-drug interactions. Provide a concise, clear warning if a severe interaction exists. If none, explicitly state 'No severe interactions identified'."
            ],
            [
                'role' => 'user',
                'content' => "Evaluate these drugs for interactions: {$drugsStr}"
            ]
        ];

        return $this->sendRequest('deepseek-chat', $messages);
    }

    /**
     * Process an OCR extracted text from a drug box and return structured data.
     */
    public function parseDrugBoxText(string $ocrText): array
    {
        $messages = [
            [
                'role' => 'system',
                'content' => "You are an AI data extractor. Given OCR text from a medicine box, extract the following JSON fields: 'brand_name', 'generic_name', 'manufacturer', 'type' (e.g. tablet, syrup), and 'description'. Return ONLY valid JSON, no markdown formatting."
            ],
            [
                'role' => 'user',
                'content' => $ocrText
            ]
        ];

        $response = $this->sendRequest('deepseek-chat', $messages);
        $data = json_decode($response, true);
        return $data ?: [];
    }

    /**
     * Process leaflet OCR text to extract patient-friendly instructions.
     */
    public function extractLeafletInfo(string $ocrText): string
    {
        $messages = [
            [
                'role' => 'system',
                'content' => "You are a clinical AI. Summarize the following drug leaflet OCR text into clear, readable Markdown sections: Usage, Dosage, Side Effects, and Contraindications. Remove unnecessary noise."
            ],
            [
                'role' => 'user',
                'content' => $ocrText
            ]
        ];

        return $this->sendRequest('deepseek-chat', $messages);
    }

    /**
     * Visitor Chatbot restricted strictly to Pharmacy.
     */
    public function chatWithVisitor(string $userMessage, array $conversationHistory = []): string
    {
        $messages = [
            [
                'role' => 'system',
                'content' => "You are SEHTECH Pharmacy's official AI Assistant. Your goal is to help patients find medicine, understand their prescriptions, and answer health questions concisely. If a user asks about anything unrelated to pharmacy, health, or our services, you must politely decline answering."
            ]
        ];

        $messages = array_merge($messages, $conversationHistory);
        $messages[] = ['role' => 'user', 'content' => $userMessage];

        return $this->sendRequest('deepseek-chat', $messages);
    }

    /**
     * Helper to send Request to DeepSeek API.
     */
    protected function sendRequest(string $model, array $messages): string
    {
        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(30)
                ->post("{$this->baseUrl}/chat/completions", [
                    'model' => $model,
                    'messages' => $messages,
                    'temperature' => 0.2, // Low temp for factual accuracy
                ]);

            if ($response->successful()) {
                return $response->json('choices.0.message.content') ?? '';
            }

            Log::error('DeepSeek API Error', ['response' => $response->body()]);
            return "Error communicating with AI service.";

        } catch (\Exception $e) {
            Log::error('DeepSeek Exception: ' . $e->getMessage());
            return "AI Service Unavailable.";
        }
    }
}
