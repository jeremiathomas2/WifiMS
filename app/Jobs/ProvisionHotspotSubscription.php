<?php

namespace App\Jobs;

use App\Models\Subscription;
use App\Services\Mikrotik\HotspotService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProvisionHotspotSubscription implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $subscriptionId)
    {
    }

    public function handle(HotspotService $hotspot): void
    {
        $subscription = Subscription::find($this->subscriptionId);

        if ($subscription === null) {
            return;
        }

        $subscription->update(['last_provision_attempt_at' => now()]);

        $ok = $hotspot->provision($subscription);

        $subscription->update(['provision_status' => $ok ? 'synced' : 'failed']);

        if (! $ok) {
            Log::warning('Provisioning job failed', ['subscription' => $subscription->id]);
        }
    }
}