<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Router extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'name',
        'vendor',
        'ip_address',
        'api_port',
        'api_ssl',
        'api_cert_fingerprint',
        'username',
        'password',
        'status',
        'version',
        'cpu_usage',
        'memory_usage',
        'uptime',
        'last_synced_at',
        'base_url',
        'site_id',
        'model_name',
        'serial_number',
    ];

    protected function casts(): array
    {
        return [
            'api_port' => 'integer',
            'api_ssl' => 'boolean',
            'cpu_usage' => 'decimal:2',
            'memory_usage' => 'decimal:2',
            'last_synced_at' => 'datetime',
        ];
    }

    /**
     * Vendors with a driver capable of full user management via a native API.
     */
    public static function manageableVendors(): array
    {
        return ['mikrotik', 'tplink_omada'];
    }

    /**
     * Vendors that can at least be monitored (status, APs, clients best-effort).
     */
    public static function monitorableVendors(): array
    {
        return ['mikrotik', 'tplink_omada', 'tplink_cloud'];
    }

    public static function vendorOptions(): array
    {
        return [
            'mikrotik' => 'MikroTik (RouterOS)',
            'tplink_omada' => 'TP-Link Omada Controller',
            'tplink_cloud' => 'TP-Link Cloud / Tapo',
            'unknown' => 'Other / Not sure',
        ];
    }

    protected function password(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            get: fn (?string $value) => $value ? decrypt($value) : null,
            set: fn (?string $value) => $value ? encrypt($value) : null,
        );
    }

    public function getVendorLabelAttribute(): string
    {
        return self::vendorOptions()[$this->vendor] ?? ucfirst((string) $this->vendor);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function accessPoints(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AccessPoint::class);
    }
}
