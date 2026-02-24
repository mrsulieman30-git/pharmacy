<?php

namespace App\Notifications;

use App\Models\MedicationDose;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class MedicationDue extends Notification
{
    use Queueable;

    public $dose;

    public function __construct(MedicationDose $dose)
    {
        $this->dose = $dose;
    }

    public function via($notifiable)
    {
        return ['database', 'broadcast'];
    }

    public function toArray($notifiable)
    {
        $patient = $this->dose->medicationAdministration->admission->patient;
        return [
            'type' => 'Medication Due',
            'message' => "{$this->dose->medicationAdministration->drug_name} for {$patient->last_name} is due.",
            'link' => route('ipd.patient.dashboard', $this->dose->medicationAdministration->admission_id),
            'icon' => 'ClockIcon',
            'color' => 'text-amber-600 bg-amber-50'
        ];
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'title' => 'Medication Due',
            'body' => "Scheduled dose due now.",
            'link' => route('ipd.patient.dashboard', $this->dose->medicationAdministration->admission_id)
        ]);
    }
}
