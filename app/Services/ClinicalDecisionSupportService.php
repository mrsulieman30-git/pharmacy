<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class ClinicalDecisionSupportService
{
    protected $apiKey;
    protected $apiUrl = 'https://api.drugbank.com/v1/';

    public function __construct()
    {
        $this->apiKey = config('services.drugbank.api_key');
    }

    /**
     * Evaluate a lab formula safely, replacing placeholders with parameters
     *
     * @param string $formula
     * @param array $parameters
     * @return mixed
     * @throws \InvalidArgumentException
     */
    public function evaluateLabFormula(string $formula, array $parameters)
    {
        // Security check for malicious functions
        $maliciousPatterns = ['system', 'exec', 'passthru', 'shell_exec', 'eval', 'assert'];
        foreach ($maliciousPatterns as $pattern) {
            if (stripos($formula, $pattern) !== false) {
                throw new \InvalidArgumentException('SECURITY ALERT: Malicious code detected in formula.');
            }
        }

        // Replace parameters in formula
        $evaluatedFormula = $formula;
        foreach ($parameters as $key => $value) {
            $evaluatedFormula = str_replace('{' . $key . '}', $value, $evaluatedFormula);
        }

        // Only allow math operators, numbers, spaces, and parentheses
        if (!preg_match('/^[0-9\+\-\*\/\.\(\)\s]+$/', $evaluatedFormula)) {
             throw new \InvalidArgumentException('SECURITY ALERT: Invalid characters in formula.');
        }

        try {
            // Evaluate math expression safely
            // Note: In real world, use a math parser library like MathExecutor to avoid eval entirely
            // Here we ensure it's strictly numbers and basic operators from the regex above
            $result = eval("return $evaluatedFormula;");
            return $result;
        } catch (\Throwable $e) {
            throw new \InvalidArgumentException('Error evaluating formula: ' . $e->getMessage());
        }
    }

    /**
     * Check for drug-drug interactions.
     *
     * @param  array  $drugIdentifiers
     * @return \Illuminate\Http\Client\Response
     */
    public function checkDrugInteractions(array $drugIdentifiers)
    {
        return Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
        ])->post($this->apiUrl . 'ddi', [
            'drugs' => $drugIdentifiers,
        ]);
    }
}
