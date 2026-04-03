<?php

namespace App\Services;

use App\Models\Admission;
use App\Models\Bed;
use App\Models\Ward;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Bed Occupancy Predictor
 *
 * Uses historical average Length of Stay (LOS) per ward to predict
 * how many beds are likely to become available in the next 24h and 48h.
 */
class BedOccupancyPredictor
{
    /**
     * Generate a bed occupancy forecast.
     *
     * @return array
     */
    public function predict(): array
    {
        // 1. Current occupancy per ward
        $wards = Ward::withCount([
            'beds as total_beds',
            'beds as occupied_beds' => fn($q) => $q->where('status', '!=', 'Available'),
        ])->get();

        $wardData = $wards->map(function ($ward) {
            $total    = max($ward->total_beds, 1);
            $occupied = $ward->occupied_beds;
            $available = $total - $occupied;
            $pct       = round(($occupied / $total) * 100);

            return [
                'ward_id'    => $ward->id,
                'ward_name'  => $ward->name,
                'total'      => $total,
                'occupied'   => $occupied,
                'available'  => $available,
                'pct'        => $pct,
                'status'     => $pct >= 90 ? 'critical' : ($pct >= 75 ? 'warning' : 'normal'),
            ];
        })->toArray();

        // 2. Average LOS (days) from last 90 days of completed admissions
        $avgLos = Admission::query()
            ->whereNotNull('discharge_time')
            ->where('discharge_time', '>=', now()->subDays(90))
            ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, admission_time, discharge_time) / 24.0) as avg_los_days')
            ->value('avg_los_days') ?? 3.5; // fallback default

        $avgLos = max((float) $avgLos, 0.5); // minimum half a day

        // 3. Current active admissions – estimate discharge time
        $activeAdmissions = Admission::query()
            ->where('status', 'Admitted')
            ->whereNotNull('admission_time')
            ->select('id', 'admission_time', 'bed_id')
            ->get();

        $releasedIn24h = 0;
        $releasedIn48h = 0;
        $now = Carbon::now();

        foreach ($activeAdmissions as $adm) {
            $admittedAt      = Carbon::parse($adm->admission_time);
            $hoursAdmitted   = $admittedAt->diffInHours($now);
            $expectedLosHours = $avgLos * 24;
            $remainingHours   = max(0, $expectedLosHours - $hoursAdmitted);

            if ($remainingHours <= 24) {
                $releasedIn24h++;
                $releasedIn48h++;
            } elseif ($remainingHours <= 48) {
                $releasedIn48h++;
            }
        }

        // 4. Overall totals
        $totalBeds     = array_sum(array_column($wardData, 'total'));
        $totalOccupied = array_sum(array_column($wardData, 'occupied'));
        $totalAvail    = $totalBeds - $totalOccupied;
        $globalPct     = $totalBeds > 0 ? round(($totalOccupied / $totalBeds) * 100) : 0;

        return [
            'summary' => [
                'total_beds'          => $totalBeds,
                'occupied'            => $totalOccupied,
                'available_now'       => $totalAvail,
                'occupancy_pct'       => $globalPct,
                'avg_los_days'        => round($avgLos, 1),
                'predicted_24h_free'  => $releasedIn24h,
                'predicted_48h_free'  => $releasedIn48h,
                'status'              => $globalPct >= 90 ? 'critical' : ($globalPct >= 75 ? 'warning' : 'normal'),
            ],
            'wards' => $wardData,
        ];
    }
}
