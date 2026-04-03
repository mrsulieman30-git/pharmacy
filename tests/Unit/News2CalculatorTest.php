<?php

namespace Tests\Unit;

use App\Services\News2Calculator;
use PHPUnit\Framework\TestCase;

class News2CalculatorTest extends TestCase
{
    /**
     * Test normal vitals → Low score.
     */
    public function test_normal_vitals_return_low_score(): void
    {
        $result = News2Calculator::calculate([
            'respiratory_rate'   => 16,
            'oxygen_saturation'  => 98,
            'bp_systolic'        => 120,
            'heart_rate'         => 75,
            'temperature_celsius' => 37.0,
        ]);

        $this->assertSame(0, $result['score']);
        $this->assertSame('Low', $result['level']);
    }

    /**
     * Test a critical set of vitals → High score ≥ 7.
     */
    public function test_critical_vitals_return_high_score(): void
    {
        $result = News2Calculator::calculate([
            'respiratory_rate'   => 28,   // +3
            'oxygen_saturation'  => 90,   // +3
            'bp_systolic'        => 85,   // +3
            'heart_rate'         => 135,  // +3
            'temperature_celsius' => 34.5, // +3
        ]);

        $this->assertGreaterThanOrEqual(7, $result['score']);
        $this->assertSame('High', $result['level']);
    }

    /**
     * Test medium risk vitals → Score 5–6.
     */
    public function test_medium_vitals_return_medium_level(): void
    {
        $result = News2Calculator::calculate([
            'respiratory_rate'   => 23,   // +2
            'oxygen_saturation'  => 94,   // +1
            'bp_systolic'        => 115,  // +0
            'heart_rate'         => 105,  // +1  — Total = 4+? let's adjust
            'temperature_celsius' => 38.5, // +1  — Score = 5
        ]);

        $this->assertGreaterThanOrEqual(5, $result['score']);
        $this->assertLessThanOrEqual(6, $result['score']);
        $this->assertSame('Medium', $result['level']);
    }

    /**
     * Test respiratory rate boundary values.
     */
    public function test_respiratory_rate_scoring(): void
    {
        // RR ≤8 → 3
        $r1 = News2Calculator::calculate(['respiratory_rate' => 7]);
        $this->assertSame(3, $r1['breakdown']['respiratory_rate']['score']);

        // RR 9–11 → 1
        $r2 = News2Calculator::calculate(['respiratory_rate' => 10]);
        $this->assertSame(1, $r2['breakdown']['respiratory_rate']['score']);

        // RR 12–20 → 0
        $r3 = News2Calculator::calculate(['respiratory_rate' => 15]);
        $this->assertSame(0, $r3['breakdown']['respiratory_rate']['score']);

        // RR 21–24 → 2
        $r4 = News2Calculator::calculate(['respiratory_rate' => 22]);
        $this->assertSame(2, $r4['breakdown']['respiratory_rate']['score']);

        // RR ≥25 → 3
        $r5 = News2Calculator::calculate(['respiratory_rate' => 30]);
        $this->assertSame(3, $r5['breakdown']['respiratory_rate']['score']);
    }

    /**
     * Test SpO2 boundary values.
     */
    public function test_spo2_scoring(): void
    {
        $cases = [
            [90, 3], [92, 2], [93, 2], [94, 1], [95, 1], [96, 0], [100, 0],
        ];
        foreach ($cases as [$val, $expected]) {
            $r = News2Calculator::calculate(['oxygen_saturation' => $val]);
            $this->assertSame($expected, $r['breakdown']['oxygen_saturation']['score'],
                "SpO2={$val} should score {$expected}");
        }
    }

    /**
     * Test consciousness adds score of 3 when not Alert.
     */
    public function test_consciousness_avpu_non_alert_adds_three(): void
    {
        $result = News2Calculator::calculate(['consciousness' => 'V']);
        $this->assertSame(3, $result['breakdown']['consciousness']['score']);
        $this->assertSame(3, $result['score']);
    }

    /**
     * Calculate returns structured array with expected keys.
     */
    public function test_result_structure(): void
    {
        $result = News2Calculator::calculate(['heart_rate' => 80]);
        $this->assertArrayHasKey('score', $result);
        $this->assertArrayHasKey('level', $result);
        $this->assertArrayHasKey('action', $result);
        $this->assertArrayHasKey('breakdown', $result);
        $this->assertArrayHasKey('level_color', $result);
    }

    /**
     * Test that missing optional fields don't cause errors.
     */
    public function test_empty_vitals_return_zero_score(): void
    {
        $result = News2Calculator::calculate([]);
        $this->assertSame(0, $result['score']);
        $this->assertSame('Low', $result['level']);
        $this->assertEmpty($result['breakdown']);
    }
}
