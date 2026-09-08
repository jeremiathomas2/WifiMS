<?php

namespace App\Services\Network;

use App\Models\Router;
use App\Services\Mikrotik\MikrotikClient;

/**
 * Adapter exposing the raw RouterOS client through the shared device
 * contract. Live per-client throughput is derived from byte deltas between
 * polls (RouterOS active-print does not report speed directly).
 */
class MikrotikNetworkDevice implements NetworkDeviceClient
{
    private ?MikrotikClient $client = null;

    /**
     * @var array<string, array{at:int, in:int, out:int}>
     */
    private array $lastPoll = [];

    public function __construct(private readonly Router $router)
    {
    }

    public function client(): MikrotikClient
    {
        return $this->client ??= (new MikrotikClient())->resource($this->router);
    }

    public function systemInfo(): array
    {
        $state = $this->client()->getSystemResource();

        return [
            'vendor' => 'mikrotik',
            'version' => $state['version'] ?? null,
            'model' => $state['board-name'] ?? $this->router->model_name,
            'serial' => $state['serial-number'] ?? $this->router->serial_number,
            'cpu_load' => isset($state['cpu-load']) ? (float) $state['cpu-load'] : null,
            'uptime' => $state['uptime'] ?? null,
            'free_memory' => isset($state['free-memory']) ? (float) $state['free-memory'] : null,
            'total_memory' => isset($state['total-memory']) ? (float) $state['total-memory'] : null,
            'free_hdd' => isset($state['free-hdd-space']) ? (float) $state['free-hdd-space'] : null,
            'total_hdd' => isset($state['total-hdd-space']) ? (float) $state['total-hdd-space'] : null,
        ];
    }

    public function accessPoints(): array
    {
        return $this->client()->getAccessPoints();
    }

    public function activeSessions(): array
    {
        $registrations = collect($this->client()->getWirelessRegistrations())
            ->mapWithKeys(fn (array $row) => [
                strtoupper((string) ($row['mac-address'] ?? '')) => $row['interface'] ?? null,
            ])
            ->filter()
            ->all();

        $now = microtime(true);
        $sessions = [];

        foreach ($this->client()->getActiveSessions() as $session) {
            $bytesIn = (int) ($session['bytes-in'] ?? 0);
            $bytesOut = (int) ($session['bytes-out'] ?? 0);
            $mac = strtoupper((string) ($session['mac-address'] ?? ''));
            [$speedUp, $speedDown] = $this->deltaSpeeds($mac, $bytesIn, $bytesOut, $now);

            $sessions[] = [
                'id' => $session['.id'] ?? null,
                'user' => $session['user'] ?? null,
                'address' => $session['address'] ?? null,
                'mac' => $session['mac-address'] ?? null,
                'ap_name' => $registrations[$mac] ?? null,
                'bytes_in' => $bytesIn,
                'bytes_out' => $bytesOut,
                'bytes_total' => $bytesIn + $bytesOut,
                'uptime' => $session['uptime'] ?? null,
                'authorized' => ($session['authorized'] ?? '') === 'true',
                'speed_mbps_up' => $speedUp,
                'speed_mbps_down' => $speedDown,
            ];
        }

        $this->prunePoll($now);

        return $sessions;
    }

    public function hotspotUsers(): array
    {
        return $this->client()->getHotspotUsers();
    }

    public function addHotspotUser(string $name, string $password, string $profile, ?int $limitBytesTotal = null, ?int $limitUptimeSeconds = null): void
    {
        $this->client()->addHotspotUser($name, $password, $profile, $limitBytesTotal, $limitUptimeSeconds);
    }

    public function setHotspotUserLimits(string $name, ?int $limitBytesTotal = null, ?int $limitUptimeSeconds = null): void
    {
        $this->client()->setHotspotUserLimits($name, $limitBytesTotal, $limitUptimeSeconds);
    }

    public function setHotspotUserSpeed(string $name, ?float $upMbps, ?float $downMbps): void
    {
        $this->client()->setHotspotUserSpeed($name, $upMbps, $downMbps);
    }

    public function setHotspotUserPassword(string $name, string $password): void
    {
        $this->client()->setHotspotUserPassword($name, $password);
    }

    public function disableHotspotUser(string $name): void
    {
        $this->client()->disableHotspotUser($name);
    }

    public function enableHotspotUser(string $name): void
    {
        $this->client()->enableHotspotUser($name);
    }

    public function removeHotspotUser(string $name): void
    {
        $this->client()->removeHotspotUser($name);
    }

    public function kickSession(string $user, ?string $mac = null): void
    {
        $this->client()->kickActiveSession($user, $mac);
    }

    public function disconnect(): void
    {
        $this->client?->disconnect();
    }

    private function deltaSpeeds(string $mac, int $bytesIn, int $bytesOut, float $now): array
    {
        $previous = $this->lastPoll[$mac] ?? null;
        $this->lastPoll[$mac] = ['at' => $now, 'in' => $bytesIn, 'out' => $bytesOut];

        if ($previous === null) {
            return [null, null];
        }

        $elapsed = max($now - $previous['at'], 0.001);
        $up = round((max($bytesOut - $previous['out'], 0) * 8) / ($elapsed * 1_000_000), 2);
        $down = round((max($bytesIn - $previous['in'], 0) * 8) / ($elapsed * 1_000_000), 2);

        return [$up, $down];
    }

    private function prunePoll(float $now): void
    {
        foreach ($this->lastPoll as $mac => $entry) {
            if (($now - $entry['at']) > 300) {
                unset($this->lastPoll[$mac]);
            }
        }
    }
}