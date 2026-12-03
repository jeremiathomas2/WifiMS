<?php

namespace App\Services\Notifications;

use App\Models\User;
use App\Notifications\OperationalNotification;
use Illuminate\Support\Facades\Log;

class InAppNotificationService
{
    /**
     * @param  array<int, string>|null  $roles
     */
    public function notifyRoles(
        string $event,
        string $title,
        string $message,
        ?string $url = null,
        string $severity = 'info',
        ?int $exceptUserId = null,
        ?array $roles = null,
    ): void {
        $roles ??= [User::ROLE_ADMIN];

        User::query()
            ->whereIn('role', $roles)
            ->when($exceptUserId !== null, fn ($query) => $query->whereKeyNot($exceptUserId))
            ->orderBy('id')
            ->get()
            ->each(fn (User $user) => $this->notify($user, $event, $title, $message, $url, $severity));
    }

    public function notify(
        User $user,
        string $event,
        string $title,
        string $message,
        ?string $url = null,
        string $severity = 'info',
    ): void {
        if (! $user->wantsNotification($event)) {
            return;
        }

        try {
            $user->notify(new OperationalNotification([
                'title' => $title,
                'message' => $message,
                'url' => $url,
                'icon' => $this->iconFor($severity),
                'severity' => $severity,
                'event' => $event,
            ]));
        } catch (\Throwable $exception) {
            // A notification must never roll back or break the business action
            // that triggered it. Keep the failure in the application log.
            Log::warning('Unable to create in-app notification.', [
                'user_id' => $user->id,
                'event' => $event,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function iconFor(string $severity): string
    {
        return match ($severity) {
            'success' => 'fa-circle-check',
            'warning' => 'fa-triangle-exclamation',
            'error' => 'fa-circle-exclamation',
            default => 'fa-bell',
        };
    }
}
