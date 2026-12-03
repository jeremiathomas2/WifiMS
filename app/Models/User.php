<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'notification_preferences'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const ROLE_ADMIN = 'admin';

    public const ROLE_OPERATOR = 'operator';

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => 'string',
            'notification_preferences' => 'array',
        ];
    }

    /**
     * @return array<string, bool>
     */
    public static function notificationPreferenceDefaults(): array
    {
        return [
            'payment_received' => true,
            'refund_requested' => true,
            'refund_updated' => true,
            'network_alert' => true,
            'expiry_alert' => true,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function notificationPreferenceLabels(): array
    {
        return [
            'payment_received' => 'Successful payments',
            'refund_requested' => 'Refund requests',
            'refund_updated' => 'Refund decisions',
            'network_alert' => 'Network device alerts',
            'expiry_alert' => 'Expiring subscriptions',
        ];
    }

    public function wantsNotification(string $event): bool
    {
        $preferences = array_merge(self::notificationPreferenceDefaults(), $this->notification_preferences ?? []);

        return (bool) ($preferences[$event] ?? true);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isOperator(): bool
    {
        return $this->role === self::ROLE_OPERATOR;
    }
}
