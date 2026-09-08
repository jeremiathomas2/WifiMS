<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Voucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_id',
        'package_id',
        'amount',
        'pin',
        'status',
        'notes',
        'payment_id',
        'used_by_subscriber_id',
        'redeemed_subscription_id',
        'used_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'used_at' => 'datetime',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(VoucherBatch::class, 'batch_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function usedBy(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class, 'used_by_subscriber_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }

    public function scopeUnused($query)
    {
        return $query->where('status', 'unused');
    }
}
