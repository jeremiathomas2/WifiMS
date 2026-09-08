<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccessPoint extends Model
{
    use HasFactory;

    protected $fillable = [
        'router_id',
        'vendor_ap_id',
        'name',
        'mac',
        'model',
        'firmware',
        'status',
        'channel',
        'signal',
        'tx_rate',
        'rx_rate',
        'clients_count',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'signal' => 'decimal:2',
            'tx_rate' => 'decimal:2',
            'rx_rate' => 'decimal:2',
            'clients_count' => 'integer',
            'last_seen_at' => 'datetime',
        ];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function scopeOnline($query)
    {
        return $query->where('status', 'online');
    }
}