<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'price',
        'duration_unit',
        'duration_value',
        'speed_limit_mbps',
        'device_limit',
        'hotspot_profile',
        'description',
        'is_featured',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'duration_value' => 'integer',
            'speed_limit_mbps' => 'decimal:2',
            'device_limit' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function getDurationLabelAttribute(): string
    {
        $label = match ($this->duration_unit) {
            'hour' => $this->duration_value === 1 ? '1 Hour' : "{$this->duration_value} Hours",
            'day' => $this->duration_value === 1 ? '1 Day' : "{$this->duration_value} Days",
            'week' => $this->duration_value === 1 ? '1 Week' : "{$this->duration_value} Weeks",
            'month' => $this->duration_value === 1 ? '1 Month' : "{$this->duration_value} Months",
            default => $this->duration_unit,
        };

        return $label;
    }
}
