<?php

namespace App\Services\Mikrotik;

use App\Models\Router;
use App\Models\Subscriber;
use App\Models\Subscription;
use App\Models\UsageSnapshot;
use App\Services\Network\NetworkDeviceClient;
use App\Services\Network\NetworkDeviceService;
use Illuminate\Support\Facades\Log;

class HotspotService
{
    public function __construct(private readonly MikrotikClient $client)
    {
    }

    private function deviceFor(Subscriber $subscriber): ?NetworkDeviceClient
    {
        $router = $this->routerForSubscriber($subscriber);

        if ($router === null) {
            return null;
        }

        try {
            return app(NetworkDeviceService::class)->factory()->for($router);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Persist a point-in-time usage snapshot for every active hotspot session
     * across all routers. Returns the number of snapshots stored.
     */
    public function captureActiveUsage(): array
    {
        $routers = Router::query()->get();
        $stored = 0;

        foreach ($routers as $router) {
            try {
                $this->client->resource($router);

                $sessions = collect($this->client->getActiveSessions())
                    ->groupBy(fn (array $session) => (string) ($session['user'] ?? 'unknown'));

                $now = now();

                foreach ($sessions as $username => $group) {
                    $bytesIn = $group->sum(fn (array $session) => (int) ($session['bytes-in'] ?? 0));
                    $bytesOut = $group->sum(fn (array $session) => (int) ($session['bytes-out'] ?? 0));

                    $subscriberId = preg_match('/^u(\d+)$/', (string) $username, $matches)
                        ? (int) $matches[1]
                        : null;

                    UsageSnapshot::create([
                        'subscriber_id' => $subscriberId,
                        'router_id' => $router->id,
                        'hotspot_username' => (string) $username,
                        'bytes_in' => $bytesIn,
                        'bytes_out' => $bytesOut,
                        'bytes_total' => $bytesIn + $bytesOut,
                        'captured_at' => $now,
                    ]);

                    $stored++;
                }
            } catch (\Throwable $e) {
                Log::warning('Usage snapshot failed', [
                    'router' => $router->name,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return ['routers' => $routers->count(), 'stored' => $stored];
    }

    /**
     * Create or refresh the hotspot user for an active subscription. Each
     * subscriber maps to a stable RouterOS user name derived from their id.
     *
     * The user is provisioned with router-side enforcement (data cap and
     * uptime limit matching the package), so access stops even if this
     * application is unreachable. The reconcile:sessions sweep reconciles
     * against the exact expiry timestamps.
     */
    public function provision(Subscription $subscription): bool
    {
        $router = $this->routerFor($subscription);

        if ($router === null) {
            return false;
        }

        $subscriber = $subscription->subscriber;
        $username = $this->usernameFor($subscriber);
        $password = $this->passwordFor($subscriber);
        $profile = $subscription->package->hotspot_profile ?: 'default';

        $remainingSeconds = max(30, (int) $subscription->expires_at->diffInSeconds(now()));
        $limitBytes = $subscription->package->data_cap_mb > 0
            ? (int) $subscription->package->data_cap_mb * 1024 * 1024
            : null;

        try {
            $device = $this->deviceFor($subscriber);

            if ($device === null) {
                return false;
            }

            $exists = collect($device->hotspotUsers())
                ->first(fn (array $user): bool => ($user['name'] ?? '') === $username);

            if ($exists !== null) {
                $device->setHotspotUserPassword($username, $password);
                $device->setHotspotUserLimits($username, $limitBytes, $remainingSeconds);

                if (($subscriber->status ?? '') === 'blocked') {
                    $device->disableHotspotUser($username);
                }
            } else {
                $device->addHotspotUser($username, $password, $profile, $limitBytes, $remainingSeconds);

                if (($subscriber->status ?? '') === 'blocked') {
                    $device->disableHotspotUser($username);
                }
            }

            $this->applySpeedCap($device, $subscription, $username, $subscriber);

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

    /**
     * Enforce the per-subscriber speed cap (falls back to the package cap) on
     * the router as a symmetric hotspot rate-limit. A missing/zero cap leaves
     * any previously applied limit untouched so operators can opt in per
     * subscriber without losing an existing package cap.
     */
    private function applySpeedCap(NetworkDeviceClient $device, Subscription $subscription, string $username, Subscriber $subscriber): void
    {
        $speed = $subscriber->speed_limit_mbps ?? $subscription->package?->speed_limit_mbps;

        if ($speed === null || (float) $speed <= 0) {
            return;
        }

        $device->setHotspotUserSpeed($username, (float) $speed, (float) $speed);
    }

    /**
     * True when this subscriber currently has an internet-facing hotspot user
     * on their router (used by reconcile to detect revenue leaks: app expired
     * but router still serving).
     */
    public function hasActiveRouterUser(Subscriber $subscriber): bool
    {
        try {
            $router = $this->routerForSubscriber($subscriber);

            if ($router === null) {
                return false;
            }

            $this->client->resource($router);

            return collect($this->client->getHotspotUsers())
                ->contains(fn (array $user): bool => ($user['name'] ?? '') === $this->usernameFor($subscriber));
        } catch (\Throwable $e) {
            Log::warning('Hotspot user check failed', [
                'subscriber' => $subscriber->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function disable(Subscriber $subscriber): bool
    {
        return $this->block($subscriber);
    }

    /**
     * Block a subscriber: disable their hotspot user and kick any live
     * session. Degrades to a no-op false for vendors without user-level
     * blocking (Omada, TP-Link Cloud, catalogue).
     */
    public function block(Subscriber $subscriber): bool
    {
        $router = $this->routerForSubscriber($subscriber);

        if ($router === null) {
            return false;
        }

        try {
            $device = $this->deviceFor($subscriber);

            if ($device === null) {
                return false;
            }

            $username = $this->usernameFor($subscriber);
            $device->disableHotspotUser($username);
            $device->kickSession($username);

            return true;
        } catch (\Throwable $e) {
            Log::warning('Hotspot user block failed', [
                'subscriber' => $subscriber->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function unblock(Subscriber $subscriber): bool
    {
        $router = $this->routerForSubscriber($subscriber);

        if ($router === null) {
            return false;
        }

        try {
            $device = $this->deviceFor($subscriber);

            if ($device === null) {
                return false;
            }

            $device->enableHotspotUser($this->usernameFor($subscriber));

            return true;
        } catch (\Throwable $e) {
            Log::warning('Hotspot user unblock failed', [
                'subscriber' => $subscriber->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function kick(Subscriber $subscriber, ?string $mac = null): bool
    {
        $router = $this->routerForSubscriber($subscriber);

        if ($router === null) {
            return false;
        }

        try {
            $device = $this->deviceFor($subscriber);

            if ($device === null) {
                return false;
            }

            $device->kickSession($this->usernameFor($subscriber), $mac);

            return true;
        } catch (\Throwable $e) {
            Log::warning('Hotspot session kick failed', [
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
            $device = $this->deviceFor($subscriber);

            if ($device === null) {
                return false;
            }

            $device->removeHotspotUser($this->usernameFor($subscriber));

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

    public function routerForSubscriber(Subscriber $subscriber): ?Router
    {
        return $subscriber->branch?->routers()->first()
            ?? Router::query()->where('status', '!=', 'offline')->first()
            ?? Router::first();
    }
}
