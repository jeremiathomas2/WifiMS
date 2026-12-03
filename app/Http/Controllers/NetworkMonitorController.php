<?php

namespace App\Http\Controllers;

use App\Models\AccessPoint;
use App\Models\Package;
use App\Models\Router;
use App\Models\Setting;
use App\Services\Mikrotik\MikrotikClient;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class NetworkMonitorController extends Controller
{
    public function __construct(private readonly MikrotikClient $client)
    {
    }

    public function interfaces(): View
    {
        $data = $this->live(fn () => $this->client->getInterfaces());

        return view('network.interfaces', $data);
    }

    public function dhcp(): View
    {
        $data = $this->live(fn () => $this->client->getDhcpLeases());

        return view('network.dhcp', $data);
    }

    public function hotspotActive(): View
    {
        $data = $this->live(fn () => $this->client->getActiveSessions());

        return view('network.hotspot-servers', $data);
    }

    public function hotspotProfiles(): View
    {
        $data = $this->live(fn () => $this->client->getHotspotProfiles());

        return view('network.hotspot-profiles', $data);
    }

    public function signalMonitor(): View
    {
        $data = $this->live(fn () => $this->client->getWirelessRegistrations());

        return view('wireless.signal-monitor', $data);
    }

    public function firewall(): View
    {
        return view('network.firewall', $this->live(fn () => $this->client->getFirewallFilterRules()));
    }

    public function queues(): View
    {
        return view('network.queues', $this->live(fn () => $this->client->getSimpleQueues()));
    }

    public function pppoe(): View
    {
        return view('network.pppoe', $this->live(fn () => $this->client->getPppoeActiveSessions()));
    }

    public function walledGarden(): View
    {
        return view('network.walled-garden', $this->live(fn () => $this->client->getWalledGardenEntries()));
    }

    public function wirelessInterfaces(): View
    {
        return view('wireless.ssid-management', $this->live(fn () => $this->client->getWirelessInterfaces()));
    }

    public function accessPoints(): View
    {
        $accessPoints = AccessPoint::with('router.branch')->orderBy('name')->get();

        $stats = [
            'total' => $accessPoints->count(),
            'online' => $accessPoints->where('status', 'online')->count(),
            'offline' => $accessPoints->where('status', 'offline')->count(),
            'clients' => (int) $accessPoints->sum('clients_count'),
        ];

        return view('wireless.access-points', compact('accessPoints', 'stats'));
    }

    public function loginPage(): View
    {
        $packages = Package::query()->where('is_active', true)->orderBy('price')->get();

        return view('network.login-page', [
            'company' => (string) Setting::get('company.name', 'OnLink Net'),
            'city' => (string) Setting::get('company.city', ''),
            'packages' => $packages,
            'portalUrl' => route('portal.index'),
            'settingsUrl' => route('settings.general'),
        ]);
    }

    /**
     * Pull live data from the first configured router, degrading gracefully
     * when no router is configured or the router is unreachable.
     *
     * @param  callable(): array<int, array<string, string>>  $pull
     * @return array{router: ?Router, rows: array<int, array<string, string>>, error: ?string, synced_at: ?\DateTimeInterface}
     */
    private function live(callable $pull): array
    {
        $router = Router::query()->orderBy('id')->first();

        if ($router === null) {
            return ['router' => null, 'rows' => [], 'error' => 'No router configured yet.', 'synced_at' => null];
        }

        try {
            $this->client->resource($router);
            $rows = $pull();

            return ['router' => $router, 'rows' => $rows, 'error' => null, 'synced_at' => now()];
        } catch (\Throwable $e) {
            Log::warning('Live network pull failed', [
                'router' => $router->name,
                'error' => $e->getMessage(),
            ]);

            return ['router' => $router, 'rows' => [], 'error' => $e->getMessage(), 'synced_at' => now()];
        }
    }
}
