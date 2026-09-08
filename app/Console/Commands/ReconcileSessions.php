<?php

namespace App\Console\Commands;

use App\Models\Router;
use App\Models\Subscriber;
use App\Services\Mikrotik\HotspotService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ReconcileSessions extends Command
{
    protected $signature = 'reconcile:sessions';

    protected $description = 'Reconcile router hotspot users against active subscriptions in the database';

    public function handle(HotspotService $hotspot): int
    {
        if (Router::query()->get()->isEmpty()) {
            $this->info('No routers configured; nothing to reconcile.');

            return self::SUCCESS;
        }

        $subscribers = Subscriber::query()
            ->with('subscriptions')
            ->get()
            ->filter(fn (Subscriber $subscriber) => $hotspot->routerForSubscriber($subscriber) !== null);

        $provisioned = 0;
        $disabled = 0;
        $errors = 0;

        foreach ($subscribers as $subscriber) {
            // A user with no future service must be cut off (closes the
            // "app says expired, router still serving" revenue leak); a user
            // with service but no router user gets created (closes the
            // "paid but router user never created" leak after a crash).
            $hasRouterUser = $hotspot->hasActiveRouterUser($subscriber);
            $hasService = $subscriber->subscriptions()
                ->where('status', 'active')
                ->where('expires_at', '>', now())
                ->exists();

            try {
                if ($hasService && ! $hasRouterUser) {
                    $active = $subscriber->activeSubscription();

                    if ($active !== null && $hotspot->provision($active)) {
                        $provisioned++;
                    }
                } elseif (! $hasService && $hasRouterUser) {
                    if ($hotspot->disable($subscriber)) {
                        $disabled++;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Session reconciliation error', [
                    'subscriber' => $subscriber->id,
                    'error' => $e->getMessage(),
                ]);
                $errors++;
            }
        }

        $this->info("Reconcile sessions: {$provisioned} provisioned, {$disabled} disabled, {$errors} errors.");

        return self::SUCCESS;
    }
}