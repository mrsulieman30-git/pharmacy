<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class AppNotification extends Notification
{
    // NOTE: No ShouldQueue — fires synchronously straight to the database.
    // This guarantees delivery without needing a queue worker running.

    public string $title;
    public string $message;
    public ?string $actionUrl;
    public string $type; // 'info', 'success', 'warning', 'error', 'danger'

    /**
     * Create a new notification instance.
     */
    public function __construct(string $title, string $message, ?string $actionUrl = null, string $type = 'info')
    {
        $this->title     = $title;
        $this->message   = $message;
        $this->actionUrl = $actionUrl;
        $this->type      = $type;
    }

    /**
     * Get the notification's delivery channels.
     * 100% system-based — database only, no third-party services.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title'      => $this->title,
            'message'    => $this->message,
            'action_url' => $this->actionUrl,
            'type'       => $this->type,
            'icon'       => $this->getIconForType($this->type),
        ];
    }

    private function getIconForType(string $type): string
    {
        return match ($type) {
            'success'          => 'CheckCircleIcon',
            'warning'          => 'ExclamationTriangleIcon',
            'error', 'danger'  => 'XCircleIcon',
            default            => 'InformationCircleIcon',
        };
    }
}
