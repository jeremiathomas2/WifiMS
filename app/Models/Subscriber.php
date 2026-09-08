<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subscriber extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'branch_id',
        'router_id',
        'name',
        'phone',
        'email',
        'status',
        'device_limit',
        'speed_limit_mbps',
        'auto_renew_consent',
        'payment_token',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'device_limit' => 'integer',
            'speed_limit_mbps' => 'decimal:2',
            'auto_renew_consent' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->orderByDesc('expires_at')
            ->first();
    }

    public function scopeWhereActive($query)
    {
        return $query->whereHas('subscriptions', fn ($q) => $q
            ->where('status', 'active')
            ->where('expires_at', '>', now()));
    }

    public function scopeWhereExpired($query)
    {
        return $query->whereDoesntHave('subscriptions', fn ($q) => $q
            ->where('status', 'active')
            ->where('expires_at', '>', now()));
    }

    public function scopeWhereExpiring($query, int $hours = 24)
    {
        return $query->whereHas('subscriptions', fn ($q) => $q
            ->where('status', 'active')
            ->whereBetween('expires_at', [now(), now()->addHours($hours)]));
    }
}
