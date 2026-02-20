<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Appointment;
use App\Notifications\AppNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class SendAppointmentReminders extends Command
{
    protected $signature = 'appointments:remind';
    protected $description = 'Send notifications for appointments starting in 10 minutes';

    public function handle()
    {
        // Check window: Appointments starting between 9 and 11 minutes from now
        $start = Carbon::now()->addMinutes(9);
        $end = Carbon::now()->addMinutes(11);

        $appointments = Appointment::whereBetween('appointment_time', [$start, $end])
            ->where('status', 'Scheduled')
            ->with(['clinician', 'patient'])
            ->get();

        foreach ($appointments as $appt) {
            // Use Cache to prevent duplicate notifications for the same appointment
            $cacheKey = "appt_remind_{$appt->id}";

            if (!Cache::has($cacheKey)) {
                // Notify Doctor
                if ($appt->clinician) {
                    $appt->clinician->notify(new AppNotification(
                        'Upcoming Appointment',
                        "You have an appointment with {$appt->patient->first_name} in 10 minutes.",
                        route('consultation.create', $appt->id),
                        'warning'
                    ));
                }

                // Cache for 1 hour so we don't send again
                Cache::put($cacheKey, true, 3600);

                $this->info("Reminder sent for Appointment #{$appt->id}");
            }
        }
    }
}
