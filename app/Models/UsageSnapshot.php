<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsageSnapshot extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'subscriber_id',
        'router_id',
        'ap_id',
        'hotspot_username',
        'mac',
        'bytes_in',
        'bytes_out',
        'bytes_total',
        'speed_mbps_up',
        'speed_mbps_down',
        'captured_at',
    ];

    protected $casts = [
        'bytes_in' => 'integer',
        'bytes_out' => 'integer',
        'bytes_total' => 'integer',
        'speed_mbps_up' => 'decimal:2',
        'speed_mbps_down' => 'decimal:2',
        'captured_at' => 'datetime',
    ];

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function accessPoint(): BelongsTo
    {
        return $this->belongsTo(AccessPoint::class, 'ap_id');
    }
}