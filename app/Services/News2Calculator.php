<?php

namespace App\Services;

/**
 * National Early Warning Score 2 (NEWS2) Calculator
 *
 * Calculates the NEWS2 score from a patient's vital signs.
 * Scores 0–4 = Low, 5–6 = Medium, 7+ = High (clinical escalation required).
 *
 * Reference: Royal College of Physicians NEWS2 (2017)
 */
class News2Calculator
{
    /**
     * Calculate the NEWS2 score from a vitals data array.
     *
     * @param array $vitals  Keys: respiratory_rate, oxygen_saturation, bp_systolic,
     *                              heart_rate, temperature_celsius, consciousness (optional)
     * @return array  ['score' => int, 'level' => string, 'level_color' => string, 'breakdown' => array]
     */
    public static function calculate(array $vitals): array
    {
        $breakdown = [];
        $total = 0;

        // 1. Respiratory Rate
        if (isset($vitals['respiratory_rate']) && $vitals['respiratory_rate'] !== null) {
            $rr    = (int) $vitals['respiratory_rate'];
            $score = self::scoreRR($rr);
            $breakdown['respiratory_rate'] = ['value' => $rr, 'score' => $score, 'label' => 'Resp. Rate'];
            $total += $score;
        }

        // 2. SpO2 (oxygen saturation)
        $spo2Raw = $vitals['oxygen_saturation'] ?? $vitals['spo2'] ?? null;
        if ($spo2Raw !== null) {
            $spo2  = (int) $spo2Raw;
            $score = self::scoreSpo2($spo2);
            $breakdown['oxygen_saturation'] = ['value' => $spo2, 'score' => $score, 'label' => 'SpO₂'];
            $total += $score;
        }

        // 3. Systolic Blood Pressure
        if (isset($vitals['bp_systolic']) && $vitals['bp_systolic'] !== null) {
            $sbp   = (int) $vitals['bp_systolic'];
            $score = self::scoreSBP($sbp);
            $breakdown['bp_systolic'] = ['value' => $sbp, 'score' => $score, 'label' => 'Systolic BP'];
            $total += $score;
        }

        // 4. Heart Rate
        if (isset($vitals['heart_rate']) && $vitals['heart_rate'] !== null) {
            $hr    = (int) $vitals['heart_rate'];
            $score = self::scoreHR($hr);
            $breakdown['heart_rate'] = ['value' => $hr, 'score' => $score, 'label' => 'Heart Rate'];
            $total += $score;
        }

        // 5. Temperature
        $tempRaw = $vitals['temperature_celsius'] ?? $vitals['temperature'] ?? null;
        if ($tempRaw !== null) {
            $temp  = (float) $tempRaw;
            $score = self::scoreTemperature($temp);
            $breakdown['temperature'] = ['value' => $temp, 'score' => $score, 'label' => 'Temperature'];
            $total += $score;
        }

        // 6. Consciousness (AVPU) – optional field
        // 0 = Alert, 3 = Voice/Pain/Unresponsive
        $avpu = $vitals['consciousness'] ?? 'A';
        if (strtoupper($avpu) !== 'A') {
            $breakdown['consciousness'] = ['value' => $avpu, 'score' => 3, 'label' => 'Consciousness'];
            $total += 3;
        }

        [$level, $levelColor, $levelBg, $action] = self::classifyLevel($total);

        return [
            'score'      => $total,
            'level'      => $level,
            'level_color' => $levelColor,
            'level_bg'   => $levelBg,
            'action'     => $action,
            'breakdown'  => $breakdown,
        ];
    }

    // ─── Scoring helpers ──────────────────────────────────────────────────────

    private static function scoreRR(int $rr): int
    {
        if ($rr <= 8)              return 3;
        if ($rr <= 11)             return 1;
        if ($rr <= 20)             return 0;
        if ($rr <= 24)             return 2;
        return 3;                  // ≥25
    }

    private static function scoreSpo2(int $spo2): int
    {
        if ($spo2 <= 91) return 3;
        if ($spo2 <= 93) return 2;
        if ($spo2 <= 95) return 1;
        return 0;                  // ≥96
    }

    private static function scoreSBP(int $sbp): int
    {
        if ($sbp <= 90)            return 3;
        if ($sbp <= 100)           return 2;
        if ($sbp <= 110)           return 1;
        if ($sbp <= 219)           return 0;
        return 3;                  // ≥220
    }

    private static function scoreHR(int $hr): int
    {
        if ($hr <= 40)             return 3;
        if ($hr <= 50)             return 1;
        if ($hr <= 90)             return 0;
        if ($hr <= 110)            return 1;
        if ($hr <= 130)            return 2;
        return 3;                  // ≥131
    }

    private static function scoreTemperature(float $temp): int
    {
        if ($temp <= 35.0)         return 3;
        if ($temp <= 36.0)         return 1;
        if ($temp <= 38.0)         return 0;
        if ($temp <= 39.0)         return 1;
        return 2;                  // ≥39.1
    }

    private static function classifyLevel(int $score): array
    {
        if ($score <= 4) {
            return ['Low', 'text-emerald-700', 'bg-emerald-50 border-emerald-200', 'Continue routine monitoring.'];
        }
        if ($score <= 6) {
            return ['Medium', 'text-amber-700', 'bg-amber-50 border-amber-200', 'Increase monitoring frequency. Inform senior nurse.'];
        }
        // ≥7
        return ['High', 'text-red-700', 'bg-red-50 border-red-200', 'Urgent clinical review required. Notify responsible doctor immediately.'];
    }
}
