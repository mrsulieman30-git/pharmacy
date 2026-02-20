<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $title;
    public $message;
    public $actionUrl;
    public $type; // 'info', 'success', 'warning', 'error'

    /**
     * Create a new notification instance.
     */
    public function __construct($title, $message, $actionUrl = null, $type = 'info')
    {
        $this->title = $title;
        $this->message = $message;
        $this->actionUrl = $actionUrl;
        $this->type = $type;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['database']; // Can add 'mail' or 'broadcast' later
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'action_url' => $this->actionUrl,
            'type' => $this->type,
            'icon' => $this->getIconForType($this->type),
        ];
    }

    private function getIconForType($type)
    {
        return match ($type) {
            'success' => 'CheckCircleIcon',
            'warning' => 'ExclamationTriangleIcon',
            'error' => 'XCircleIcon',
            default => 'InformationCircleIcon',
        };
    }
}
