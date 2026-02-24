<?php

namespace App\Notifications;

use App\Models\Admission;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class NewAdmission extends Notification
{
    use Queueable;

    public $admission;

    public function __construct(Admission $admission)
    {
        $this->admission = $admission;
    }

    public function via($notifiable)
    {
        return ['database', 'broadcast'];
    }

    public function toArray($notifiable)
    {
        return [
            'type' => 'IPD Admission',
            'message' => "New patient admitted to Bed {$this->admission->bed->bed_number}",
            'link' => route('ipd.patient.dashboard', $this->admission->id),
            'icon' => 'BuildingOfficeIcon',
            'color' => 'text-emerald-600 bg-emerald-50'
        ];
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'title' => 'New Admission',
            'body' => "Patient {$this->admission->patient->last_name} admitted to Ward.",
            'link' => route('ipd.patient.dashboard', $this->admission->id)
        ]);
    }
}
