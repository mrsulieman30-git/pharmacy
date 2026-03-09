<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AiAssistant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
        $user = Auth::user();

        try {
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
                    // General query (Sanitized + Context Aware)
                    $response = $this->ai->answerQuery($input, $user);
                    break;
            }

            return response()->json(['answer' => $response]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('AI Assistant Error: ' . $e->getMessage());
            return response()->json([
                'answer' => "I am currently unavailable or not configured. Please contact the administrator."
            ], 200); // Return 200 so the UI doesn't crash, just shows the polite message.
        }
    }
}
