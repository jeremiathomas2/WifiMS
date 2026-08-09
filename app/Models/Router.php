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
        'ip_address',
        'api_port',
        'api_ssl',
        'username',
        'password',
        'status',
        'version',
        'cpu_usage',
        'memory_usage',
        'uptime',
        'last_synced_at',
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

    protected function password(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            get: fn (?string $value) => $value ? decrypt($value) : null,
            set: fn (?string $value) => $value ? encrypt($value) : null,
        );
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
