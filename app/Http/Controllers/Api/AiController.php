<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AiAssistant;
use Illuminate\Http\Request;

class AiController extends Controller
{
    protected $ai;

    public function __construct(AiAssistant $ai)
    {
        $this->ai = $ai;
    }

    public function ask(Request $request)
    {
        $request->validate([
            'prompt' => 'required|string|max:500',
            'type' => 'required|in:explain,summary,interaction,general'
        ]);

        $input = $request->input('prompt');

        // Route to correct method
        switch ($request->input('type')) {
            case 'explain':
                $response = $this->ai->explainMedicalTerm($input);
                break;
            case 'interaction':
                // Expects comma separated list
                $drugs = array_map('trim', explode(',', $input));
                $response = $this->ai->checkDrugInteractions($drugs);
                break;
            default:
                // General query (Sanitized)
                $safePrompt = $this->ai->sanitize($input);
                // We access the private 'askAi' via a public wrapper if needed,
                // but for now let's just use explainMedicalTerm as a proxy for general queries
                // or expose a 'generalQuery' method in service.
                // Let's stick to 'explainMedicalTerm' logic for now as it uses the same generic prompt structure.
                $response = $this->ai->explainMedicalTerm($safePrompt, 'general query');
                break;
        }

        return response()->json(['answer' => $response]);
    }
}
