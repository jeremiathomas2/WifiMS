<?php

namespace App\Console\Commands;

use App\Models\Subscriber;
use App\Models\Subscription;
use App\Services\Mikrotik\HotspotService;
use Illuminate\Console\Command;

class ExpireSubscriptions extends Command
{
    protected $signature = 'subscriber:expire';

    protected $description = 'Mark overdue subscriptions as expired and disable their hotspot users';

    public function handle(HotspotService $hotspot): int
    {
        $graceHours = (int) config('payment.billing.auto_renew.grace_hours', 24);

        $due = Subscription::query()
            ->where('status', 'active')
            ->where('expires_at', '<', now())
            ->where(function ($q) use ($graceHours): void {
                // A subscription whose renewal is currently being charged stays
                // active through the grace period, so auto-renewing customers
                // are never cut off between expiry and the charge landing.
                $q->whereDoesntHave('payments', function ($q) use ($graceHours): void {
                    $q->where('status', 'pending')
                        ->where('created_at', '>=', now()->subHours($graceHours));
                });
            })
            ->with('subscriber')
            ->get();

        $count = 0;

        foreach ($due as $subscription) {
            $subscription->update(['status' => 'expired']);
            $count++;

            if ($subscription->subscriber?->activeSubscription() === null) {
                $subscription->subscriber->update(['status' => 'expired']);
                $hotspot->disable($subscription->subscriber);
            }
        }

        $this->info("Expired {$count} subscription(s).");

        return self::SUCCESS;
    }
}
