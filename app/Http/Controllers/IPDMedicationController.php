<?php

namespace App\Http\Controllers;

use App\Models\MedicationAdministration;
use App\Models\MedicationDose;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class IPDMedicationController extends Controller
{
    /**
     * Pharmacy statuses that mean the item is dispensed / ready.
     * Update these to match your OrderItem.status values if different.
     */
    private const PHARMACY_DISPENSED_STATUSES = [
        'Completed',
        'Dispensed',
        'Result Ready',
        'Ready'
    ];

    /**
     * Fetch the MAR (Medication Administration Record) for an admission.
     * - Eager-loads doses, orderItem, orderedBy (prescriber)
     * - Auto-syncs prescriptions that are pending and whose OrderItem shows pharmacy dispensed
     * - Auto-marks missed doses (pending > 30 minutes after scheduled_time)
     *
     * @param  int  $admissionId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getMar($admissionId)
    {
        $prescriptions = MedicationAdministration::where('admission_id', $admissionId)
            ->with(['doses', 'orderItem', 'orderedBy'])
            ->latest()
            ->get();

        $updatesMade = false;

        foreach ($prescriptions as $rx) {
            // 1) AUTO-SYNC PHARMACY -> Activate prescription and seed first-dose placeholder
            if (in_array($rx->status, ['Pending', 'Pending Pharmacy']) && $rx->orderItem) {
                $pharmacyStatus = $rx->orderItem->status;
                $isDispensed = in_array($pharmacyStatus, self::PHARMACY_DISPENSED_STATUSES);

                if ($isDispensed) {
                    $rx->update(['status' => 'Active']);

                    if ($rx->doses->isEmpty()) {
                        $rx->doses()->create([
                            'scheduled_time' => now(),
                            'status' => 'Pending',
                            'notes' => 'First dose generated automatically upon pharmacy dispensing.'
                        ]);
                    }

                    $updatesMade = true;
                }
            }

            // 2) AUTO-MARK MISSED DOSES -> Pending doses older than 30 minutes become Missed
            foreach ($rx->doses as $dose) {
                if ($dose->status === 'Pending' &&
                    Carbon::parse($dose->scheduled_time)->addMinutes(30)->isPast()) {

                    $dose->update(['status' => 'Missed']);
                    $updatesMade = true;
                }
            }
        }

        // If we changed anything, reload so frontend immediately sees current state
        if ($updatesMade) {
            $prescriptions = MedicationAdministration::where('admission_id', $admissionId)
                ->with(['doses', 'orderItem', 'orderedBy'])
                ->latest()
                ->get();
        }

        return response()->json($prescriptions);
    }

    /**
     * Nurse (or clinician) marks an individual dose as given.
     * - Marks dose as Given (timestamp, user)
     * - If this is the first GIVEN dose for the prescription, generate remaining schedule
     * - Optionally reschedule future pending doses if administered off-schedule
     *
     * Frontend may send boolean `reschedule_future` to trigger rescheduling.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $doseId
     * @return \Illuminate\Http\RedirectResponse
     */
    public function administerDose(Request $request, $doseId)
    {
        $dose = MedicationDose::with('parent')->findOrFail($doseId);
        $rx = $dose->parent;
        $now = Carbon::now();

        // Should we shift future pending doses by the delay between scheduled and actual?
        $shouldReschedule = $request->boolean('reschedule_future', false);

        DB::transaction(function () use ($dose, $rx, $request, $now, $shouldReschedule) {
            // Mark current dose as Given
            $dose->update([
                'status' => 'Given',
                'given_at' => $now,
                'given_by_user_id' => Auth::id(),
                'notes' => $request->input('notes', $dose->notes ?? null),
            ]);

            // Count how many given doses exist for this prescription
            $givenCount = $rx->doses()->where('status', 'Given')->count();

            if ($givenCount === 1) {
                // First given dose -> generate full schedule starting from actual given time
                $this->generateRemainingSchedule($rx, $now);
            } elseif ($shouldReschedule) {
                // Not first dose but user requested rescheduling -> shift future pending doses
                $this->rescheduleFutureDoses($rx, $dose, $now);
            }
        });

        return back()->with('success', 'Dose recorded.');
    }

    /**
     * Generate remaining dose schedule for a prescription.
     * - Uses frequency (times/day) and duration_days (days)
     * - Does not duplicate already-existing doses
     *
     * @param  \App\Models\MedicationAdministration  $rx
     * @param  \DateTime|\Carbon\Carbon|string      $startTime
     * @return void
     */
    private function generateRemainingSchedule($rx, $startTime)
    {
        $frequency = (int) $rx->frequency;      // times per day
        $days = (int) $rx->duration_days;       // number of days

        if ($frequency <= 0 || $days <= 0) {
            return;
        }

        $intervalHours = 24 / $frequency;
        $totalDosesExpected = $frequency * $days;
        $existingCount = $rx->doses()->count();
        $remainingToCreate = max(0, $totalDosesExpected - $existingCount);

        if ($remainingToCreate <= 0) {
            return;
        }

        $nextTime = Carbon::parse($startTime);

        for ($i = 0; $i < $remainingToCreate; $i++) {
            $nextTime = $nextTime->copy()->addHours($intervalHours);

            MedicationDose::create([
                'medication_administration_id' => $rx->id,
                'scheduled_time' => $nextTime,
                'status' => 'Pending',
            ]);
        }
    }

    /**
     * Shift all future pending doses based on the delay between scheduled_time and actualTime.
     *
     * Example: scheduled_time was 08:00, actualTime is 10:00 -> add +2h to all future pending doses.
     *
     * @param  \App\Models\MedicationAdministration  $rx
     * @param  \App\Models\MedicationDose            $currentDose  (the dose just administered)
     * @param  \DateTime|\Carbon\Carbon|string      $actualTime
     * @return void
     */
    private function rescheduleFutureDoses($rx, $currentDose, $actualTime)
    {
        $scheduledTime = Carbon::parse($currentDose->scheduled_time);
        $actualTime = Carbon::parse($actualTime);

        // Positive or negative shift (seconds)
        $diffInSeconds = $scheduledTime->diffInSeconds($actualTime, false);

        // Select future pending doses (strictly after current dose scheduled_time)
        $futureDoses = $rx->doses()
            ->where('status', 'Pending')
            ->where('scheduled_time', '>', $currentDose->scheduled_time)
            ->get();

        foreach ($futureDoses as $futureDose) {
            $newTime = Carbon::parse($futureDose->scheduled_time)->addSeconds($diffInSeconds);
            $futureDose->update(['scheduled_time' => $newTime]);
        }
    }

    /**
     * Delete a prescription (MedicationAdministration).
     * Only the prescribing doctor (ordered_by_user_id) or an admin may delete.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        $rx = MedicationAdministration::findOrFail($id);

        $user = Auth::user();
        $isPrescriber = $user && $user->id === $rx->ordered_by_user_id;
        $isAdmin = $user && ($user->is_admin ?? false); // adjust to your admin flag

        if (! $isPrescriber && ! $isAdmin) {
            return back()->with('error', 'Only the prescribing doctor or an admin can remove this prescription.');
        }

        // Soft delete if model uses SoftDeletes; otherwise this will remove record.
        $rx->delete();

        return back()->with('success', 'Prescription removed.');
    }
}
