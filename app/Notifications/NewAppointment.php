<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class NewAppointment extends Notification
{
    use Queueable;

    public $appointment;

    public function __construct(Appointment $appointment)
    {
        $this->appointment = $appointment;
    }

    public function via($notifiable)
    {
        return ['database', 'broadcast'];
    }

    public function toArray($notifiable)
    {
        return [
            'type' => 'New Appointment',
            'message' => "{$this->appointment->patient->first_name} booked for " . $this->appointment->appointment_time->format('H:i'),
            'link' => route('appointments.index'),
            'icon' => 'CalendarIcon',
            'color' => 'text-blue-600 bg-blue-50'
        ];
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'title' => 'New Appointment',
            'body' => "New booking received.",
            'link' => route('appointments.index')
        ]);
    }
}
