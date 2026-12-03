<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OperationalNotification extends Notification
{
    use Queueable;

    /**
     * @param  array{title:string,message:string,url?:string|null,icon?:string,severity?:string,event?:string}  $payload
     */
    public function __construct(private readonly array $payload)
    {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => (string) ($this->payload['title'] ?? 'System notification'),
            'message' => (string) ($this->payload['message'] ?? ''),
            'url' => $this->payload['url'] ?? null,
            'icon' => $this->payload['icon'] ?? 'fa-bell',
            'severity' => $this->payload['severity'] ?? 'info',
            'event' => $this->payload['event'] ?? 'system',
            'created_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
