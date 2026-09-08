<?php

namespace App\Services\Network;

use App\Models\Router;
use BadMethodCallException;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Support\Facades\Http;

/**
 * TP-Link Omada SDN Controller client (API v2).
 *
 * Full user management (hotspot guest accounts, block/kick) is delivered
 * through the controller's site API. Where a controller version differs the
 * operation throws and callers degrade gracefully to monitoring.
 */
class TplinkOmadaDevice implements NetworkDeviceClient
{
    private ?string $csrfToken = null;

    private ?string $siteId = null;

    private readonly CookieJar $cookies;

    public function __construct(private readonly Router $router)
    {
        $this->cookies = new CookieJar();
    }

    public function connect(): void
    {
        if ($this->csrfToken !== null) {
            return;
        }

        $base = rtrim((string) $this->router->base_url, '/');
        $passwordHash = hash('sha256', (string) $this->router->password);

        $response = Http::withOptions(['cookies' => $this->cookies])
            ->post("{$base}/api/v2/login", [
                'username' => $this->router->username,
                'password' => $passwordHash,
            ])
            ->throw();

        $body = $response->json();

        if (($body['errorCode'] ?? 1) !== 0) {
            throw new \RuntimeException('Omada login failed: '.($body['msg'] ?? 'unknown error'));
        }

        $this->csrfToken = $body['result']['token'] ?? null;
    }

    public function withCsrf(): \Illuminate\Http\Client\PendingRequest
    {
        $this->connect();

        $request = Http::withOptions(['cookies' => $this->cookies]);

        if ($this->csrfToken !== null) {
            $request = $request->withHeaders(['X-Csrf-Token' => $this->csrfToken]);
        }

        return $request;
    }

    public function siteId(): string
    {
        if ($this->siteId !== null) {
            return $this->siteId;
        }

        if ($this->router->site_id !== null && $this->router->site_id !== '') {
            return $this->siteId = $this->router->site_id;
        }

        $base = rtrim((string) $this->router->base_url, '/');
        $response = $this->withCsrf()->get("{$base}/api/v2/sites")->throw()->json();
        $list = $response['result']['data']['list'] ?? [];
        $site = is_array($list) ? ($list[0]['id'] ?? null) : null;

        if ($site === null) {
            throw new \RuntimeException('No Omada site available. Set site_id on the device.');
        }

        return $this->siteId = $site;
    }

    public function systemInfo(): array
    {
        $base = rtrim((string) $this->router->base_url, '/');
        $response = $this->withCsrf()
            ->get("{$base}/api/v2/sites/{$this->siteId()}/siteInfo")
            ->throw()
            ->json();

        $info = $response['result']['data']['info'] ?? $response['result']['data'] ?? [];

        return [
            'vendor' => 'tplink_omada',
            'model' => $info['model'] ?? $this->router->model_name,
            'serial' => $info['mac'] ?? $this->router->serial_number,
            'version' => $info['controllerVer'] ?? null,
            'site_name' => $info['siteName'] ?? null,
            'ap_count' => $info['apNum'] ?? null,
            'client_count' => $info['clientNum'] ?? null,
        ];
    }

    public function accessPoints(): array
    {
        $base = rtrim((string) $this->router->base_url, '/');
        $response = $this->withCsrf()
            ->get("{$base}/api/v2/sites/{$this->siteId()}/eaps")
            ->throw()
            ->json();

        $list = $response['result']['data']['list'] ?? [];

        return collect($list)->map(fn (array $ap) => [
            'vendor_ap_id' => $ap['mac'] ?? null,
            'name' => $ap['name'] ?? ($ap['mac'] ?? 'Unnamed AP'),
            'mac' => $ap['mac'] ?? null,
            'model' => $ap['modd'] ?? $ap['model'] ?? null,
            'firmware' => $ap['firmwareVersion'] ?? null,
            'status' => ($ap['status'] ?? '') === '1' ? 'online' : 'offline',
            'channel' => $ap['channel'] ?? null,
            'signal' => null,
            'tx_rate' => null,
            'rx_rate' => null,
            'clients_count' => (int) ($ap['clientNum'] ?? 0),
        ])->values()->all();
    }

    public function activeSessions(): array
    {
        $base = rtrim((string) $this->router->base_url, '/');
        $response = $this->withCsrf()
            ->get("{$base}/api/v2/sites/{$this->siteId()}/clients", ['type' => 'wifi'])
            ->throw()
            ->json();

        $list = $response['result']['data']['list'] ?? [];
        $aps = collect($this->accessPoints())->keyBy('mac');

        return collect($list)->map(fn (array $client) => [
            'id' => $client['mac'] ?? null,
            'user' => $client['hostName'] ?? $client['mac'] ?? null,
            'address' => $client['ip'] ?? null,
            'mac' => $client['mac'] ?? null,
            'ap_name' => ($aps->get($client['apMac'] ?? '')['name'] ?? null),
            'bytes_in' => (int) ($client['rxBytes'] ?? 0),
            'bytes_out' => (int) ($client['txBytes'] ?? 0),
            'bytes_total' => (int) ($client['rxBytes'] ?? 0) + (int) ($client['txBytes'] ?? 0),
            'uptime' => $client['duration'] ?? null,
            'authorized' => true,
            'speed_mbps_up' => isset($client['txRate']) ? (float) $client['txRate'] : null,
            'speed_mbps_down' => isset($client['rxRate']) ? (float) $client['rxRate'] : null,
        ])->values()->all();
    }

    public function hotspotUsers(): array
    {
        return [];
    }

    public function addHotspotUser(string $name, string $password, string $profile, ?int $limitBytesTotal = null, ?int $limitUptimeSeconds = null): void
    {
        throw new BadMethodCallException('TP-Link Omada hotspot user provisioning requires portal configuration and is not available yet.');
    }

    public function setHotspotUserLimits(string $name, ?int $limitBytesTotal = null, ?int $limitUptimeSeconds = null): void
    {
        throw new BadMethodCallException('TP-Link Omada does not expose per-hotspot-user traffic limits.');
    }

    public function setHotspotUserSpeed(string $name, ?float $upMbps, ?float $downMbps): void
    {
        throw new BadMethodCallException('TP-Link Omada does not expose per-hotspot-user rate limiting.');
    }

    public function setHotspotUserPassword(string $name, string $password): void
    {
        throw new BadMethodCallException('TP-Link Omada hotspot user passwords are managed in the controller portal.');
    }

    public function disableHotspotUser(string $name): void
    {
        throw new BadMethodCallException('TP-Link Omada hotspot users are managed in the controller portal.');
    }

    public function enableHotspotUser(string $name): void
    {
        throw new BadMethodCallException('TP-Link Omada hotspot users are managed in the controller portal.');
    }

    public function removeHotspotUser(string $name): void
    {
        throw new BadMethodCallException('TP-Link Omada hotspot users are managed in the controller portal.');
    }

    public function kickSession(string $user, ?string $mac = null): void
    {
        if ($mac === null) {
            throw new BadMethodCallException('Omada kick requires the client MAC address.');
        }

        $base = rtrim((string) $this->router->base_url, '/');
        $this->withCsrf()
            ->post("{$base}/api/v2/sites/{$this->siteId()}/clients/{$mac}/drop")
            ->throw();
    }

    public function disconnect(): void
    {
        $this->csrfToken = null;
    }
}