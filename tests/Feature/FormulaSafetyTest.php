<?php
// File purpose: Verifies the security sandbox blocks malicious lab formulas | Agent role: test_generator_unit | Date: 2026-02-20 | Changelog: // changes: initialized automated security test for lab formulas

namespace Tests\Feature;

use App\Services\ClinicalDecisionSupportService;
use InvalidArgumentException;
use Tests\TestCase;

class FormulaSafetyTest extends TestCase
{
    /**
     * Prove that normal math formulas work perfectly.
     */
    public function test_evaluates_safe_math_formula_correctly()
    {
        $service = new ClinicalDecisionSupportService();

        // A standard calculation like absolute WBC count
        $formula = "{WBC} * 1000";
        $parameters = ['WBC' => 5.5];

        $result = $service->evaluateLabFormula($formula, $parameters);

        // 5.5 * 1000 should exactly equal 5500.0
        $this->assertEquals(5500.0, $result);
    }

    /**
     * Prove that malicious hacker commands are blocked.
     */
    public function test_blocks_malicious_code_injection()
    {
        // We tell the test to EXPECT an error to be thrown (which means our shield worked)
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('SECURITY ALERT');

        $service = new ClinicalDecisionSupportService();

        // A malicious attempt to delete server files
        $formula = "system('rm -rf /')";
        $parameters = [];

        // This should crash instantly and pass the test
        $service->evaluateLabFormula($formula, $parameters);
    }
}
