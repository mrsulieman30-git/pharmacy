<?php

namespace App\Notifications;

use App\Models\LabResult;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class LabResultReady extends Notification
{
    use Queueable;

    public $labResult;

    public function __construct(LabResult $labResult)
    {
        $this->labResult = $labResult;
    }

    public function via($notifiable)
    {
        return ['database', 'broadcast'];
    }

    public function toArray($notifiable)
    {
        return [
            'type' => 'Lab Result',
            'message' => "Results ready for {$this->labResult->orderItem->order->patient->last_name}",
            'link' => route('lab.review', $this->labResult->orderItem->order->patient_id),
            'icon' => 'BeakerIcon',
            'color' => 'text-indigo-600 bg-indigo-50'
        ];
    }

    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'title' => 'Lab Result Ready',
            'body' => "Test verified for {$this->labResult->orderItem->order->patient->last_name}",
            'link' => route('lab.review', $this->labResult->orderItem->order->patient_id)
        ]);
    }
}
