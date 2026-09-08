<?php

namespace App\Services\Network;

use App\Models\AccessPoint;
use App\Models\Router;
use Illuminate\Support\Facades\Log;

class NetworkDeviceService
{
    public function __construct(private readonly DeviceClientFactory $factory)
    {
    }

    public function factory(): DeviceClientFactory
    {
        return $this->factory;
    }

    /**
     * Sync a single device: refresh system info, upsert its access points and
     * mark the router online/offline. Throws on hard failures so callers can
     * decide how to surface errors.
     */
    public function sync(Router $router): void
    {
        try {
            $client = $this->factory->for($router);
            $info = $client->systemInfo();
            $aps = $client->accessPoints();

            $router->update([
                'status' => 'online',
                'version' => $this->stringValue($info['version'] ?? null) ?? $router->version,
                'model_name' => $this->stringValue($info['model'] ?? null) ?? $router->model_name,
                'serial_number' => $this->stringValue($info['serial'] ?? null) ?? $router->serial_number,
                'cpu_usage' => $this->floatValue($info['cpu_load'] ?? null),
                'memory_usage' => $this->memoryPercent($info),
                'uptime' => $this->stringValue($info['uptime'] ?? null) ?? $router->uptime,
                'last_synced_at' => now(),
            ]);

            $this->upsertAccessPoints($router, $aps);
        } catch (\Throwable $e) {
            Log::warning('Device sync failed', ['router' => $router->name, 'error' => $e->getMessage()]);
            $router->update(['status' => 'offline', 'last_synced_at' => now()]);

            throw $e;
        }
    }

    public function syncAll(): array
    {
        $results = [];

        foreach (Router::query()->orderBy('name')->get() as $router) {
            try {
                $this->sync($router);
                $results[$router->name] = 'ok';
            } catch (\Throwable) {
                $results[$router->name] = 'failed';
            }
        }

        return $results;
    }

    private function upsertAccessPoints(Router $router, array $aps): void
    {
        $now = now();

        $macToId = AccessPoint::query()
            ->where('router_id', $router->id)
            ->get()
            ->mapWithKeys(fn (AccessPoint $ap) => [$this->keyFor($ap->mac, $ap->vendor_ap_id) => $ap->id])
            ->all();

        $seen = [];

        foreach ($aps as $ap) {
            $mac = $this->stringValue($ap['mac'] ?? null);
            $vendorId = $this->stringValue($ap['vendor_ap_id'] ?? null);
            $name = $this->stringValue($ap['name'] ?? null) ?? 'Unnamed AP';
            $key = $this->keyFor($mac, $vendorId);

            if ($key === null) {
                continue;
            }

            $seen[] = $key;
            $status = $this->stringValue($ap['status'] ?? null) ?? 'unknown';
            $payload = [
                'name' => $name,
                'mac' => $mac,
                'vendor_ap_id' => $vendorId,
                'model' => $this->stringValue($ap['model'] ?? null),
                'firmware' => $this->stringValue($ap['firmware'] ?? null),
                'status' => $status,
                'channel' => $this->stringValue($ap['channel'] ?? null),
                'signal' => $this->floatValue($ap['signal'] ?? null),
                'tx_rate' => $this->floatValue($ap['tx_rate'] ?? null),
                'rx_rate' => $this->floatValue($ap['rx_rate'] ?? null),
                'clients_count' => (int) ($ap['clients_count'] ?? 0),
                'last_seen_at' => $status === 'online' ? $now : null,
            ];

            if (isset($macToId[$key])) {
                AccessPoint::query()->whereKey($macToId[$key])->update($payload);
            } else {
                AccessPoint::create($payload + ['router_id' => $router->id]);
            }
        }

        if ($seen !== []) {
            AccessPoint::query()
                ->where('router_id', $router->id)
                ->whereNotIn('id', array_values(array_intersect_key($macToId, array_flip($seen))))
                ->update(['status' => 'offline', 'last_seen_at' => null]);
        }
    }

    private function keyFor(?string $mac, ?string $vendorId): ?string
    {
        if ($mac !== null && $mac !== '') {
            return 'mac:'.strtolower($mac);
        }

        return $vendorId !== null && $vendorId !== '' ? 'id:'.$vendorId : null;
    }

    private function stringValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $string = (string) $value;

        return $string === '' ? null : $string;
    }

    private function floatValue(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        $float = (float) $value;

        return $float > 0 ? round($float, 2) : null;
    }

    private function memoryPercent(array $info): ?float
    {
        if (! isset($info['free_memory'], $info['total_memory'])) {
            return null;
        }

        $total = (float) $info['total_memory'];

        if ($total <= 0) {
            return null;
        }

        return round(max(0, 100 - (($info['free_memory'] * 100) / $total)), 2);
    }
}