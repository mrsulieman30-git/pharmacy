<?php

namespace App\Console\Commands;

use App\Models\MedicationDose;
use App\Models\User;
use App\Notifications\MedicationDue;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class CheckDueItems extends Command
{
    protected $signature = 'checklist:check-due';
    protected $description = 'Check for due medications and late labs';

    public function handle()
    {
        // 1. Check Meds Due in next 15 mins
        $doses = MedicationDose::with('medicationAdministration.admission.patient')
            ->where('status', 'Pending')
            ->whereBetween('scheduled_time', [Carbon::now(), Carbon::now()->addMinutes(15)])
            ->get();

        if ($doses->count() > 0) {
            // Notify Nurses
            $nurses = User::where('role', 'Nurse')->get();
            foreach ($doses as $dose) {
                Notification::send($nurses, new MedicationDue($dose));
            }
            $this->info("Sent {$doses->count()} medication alerts.");
        }

        // 2. Check Late Labs (Created > 4 hours ago, still Pending)
        // ... (Similar logic using LabOrderLate notification)
    }
}
