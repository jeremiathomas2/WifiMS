<?php

namespace App\Services\Mikrotik;

use App\Models\Router;
use App\Models\Subscriber;
use App\Models\Subscription;
use Illuminate\Support\Facades\Log;

class HotspotService
{
    public function __construct(private readonly MikrotikClient $client)
    {
    }

    /**
     * Create or refresh the hotspot user for an active subscription. Each
     * subscriber maps to a stable RouterOS user name derived from their id.
     */
    public function provision(Subscription $subscription): bool
    {
        $router = $this->routerFor($subscription);

        if ($router === null) {
            return false;
        }

        $username = $this->usernameFor($subscription->subscriber);
        $password = $this->passwordFor($subscription->subscriber);
        $profile = $subscription->package->hotspot_profile ?: 'default';

        try {
            $this->client->resource($router);

            $exists = collect($this->client->getHotspotUsers())
                ->first(fn (array $user): bool => ($user['name'] ?? '') === $username);

            if ($exists !== null) {
                $this->client->setHotspotUserPassword($username, $password);
            } else {
                $this->client->addHotspotUser($username, $password, $profile);
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('Hotspot provisioning failed', [
                'subscriber' => $subscription->subscriber_id,
                'router' => $router->name,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function disable(Subscriber $subscriber): bool
    {
        $router = $this->routerForSubscriber($subscriber);

        if ($router === null) {
            return false;
        }

        try {
            $this->client->resource($router);
            $this->client->disableHotspotUser($this->usernameFor($subscriber));

            return true;
        } catch (\Throwable $e) {
            Log::warning('Hotspot user disable failed', [
                'subscriber' => $subscriber->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function remove(Subscriber $subscriber): bool
    {
        $router = $this->routerForSubscriber($subscriber);

        if ($router === null) {
            return false;
        }

        try {
            $this->client->resource($router);
            $this->client->removeHotspotUser($this->usernameFor($subscriber));

            return true;
        } catch (\Throwable $e) {
            Log::warning('Hotspot user removal failed', [
                'subscriber' => $subscriber->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function usernameFor(Subscriber $subscriber): string
    {
        return 'u'.$subscriber->id;
    }

    public function passwordFor(Subscriber $subscriber): string
    {
        return strtoupper(substr(md5($subscriber->phone), 0, 8));
    }

    private function routerFor(Subscription $subscription): ?Router
    {
        return $this->routerForSubscriber($subscription->subscriber);
    }

    private function routerForSubscriber(Subscriber $subscriber): ?Router
    {
        return $subscriber->branch?->routers()->first()
            ?? Router::query()->where('status', '!=', 'offline')->first()
            ?? Router::first();
    }
}
