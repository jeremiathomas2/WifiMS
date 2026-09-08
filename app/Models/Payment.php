<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_SUCCESS = 'success';

    public const STATUS_FAILED = 'failed';

    public const STATUS_REFUNDED = 'refunded';

    protected $fillable = [
        'subscriber_id',
        'package_id',
        'subscription_id',
        'method_id',
        'method_name',
        'reference',
        'provider_ref',
        'amount',
        'status',
        'provider',
        'payload',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payload' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function method(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'method_id');
    }

    public function refund(): HasOne
    {
        return $this->hasOne(Refund::class);
    }

    public function scopeSuccess($query)
    {
        return $query->where('status', 'success');
    }

    public function markAs(string $status): void
    {
        $this->update([
            'status' => $status,
            'paid_at' => $status === 'success' ? now() : $this->paid_at,
        ]);
    }

    /**
     * Atomically transition this payment from a given status to success.
     * Returns false when another request already claimed it, which is the
     * primitive that makes payment completion idempotent under concurrency
     * (callback webhooks racing the portal polling endpoint).
     */
    public function claimForProcessing(string $fromStatus = self::STATUS_PENDING): bool
    {
        return (bool) static::query()
            ->whereKey($this->id)
            ->where('status', $fromStatus)
            ->update([
                'status' => self::STATUS_SUCCESS,
                'paid_at' => now(),
            ]);
    }
}
