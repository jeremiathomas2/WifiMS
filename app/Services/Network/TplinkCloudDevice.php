<?php

namespace App\Services\Network;

use App\Models\Router;
use BadMethodCallException;

/**
 * TP-Link Cloud / Tapo best-effort monitoring.
 *
 * The unofficial cloud API is session/account bound and does not expose
 * real-time per-client throughput or AP inventory reliably, so the adapter
 * records catalogue details only and reports live data as empty rather than
 * fabricating values.
 */
class TplinkCloudDevice implements NetworkDeviceClient
{
    public function __construct(private readonly Router $router)
    {
    }

    public function systemInfo(): array
    {
        return [
            'vendor' => 'tplink_cloud',
            'model' => $this->router->model_name,
            'serial' => $this->router->serial_number,
            'version' => $this->router->version,
            'note' => 'Live metrics are not available through the TP-Link Cloud API.',
        ];
    }

    public function accessPoints(): array
    {
        return [];
    }

    public function activeSessions(): array
    {
        return [];
    }

    public function hotspotUsers(): array
    {
        return [];
    }

    public function addHotspotUser(string $name, string $password, string $profile, ?int $limitBytesTotal = null, ?int $limitUptimeSeconds = null): void
    {
        throw new BadMethodCallException('TP-Link Cloud does not expose hotspot user provisioning.');
    }

    public function setHotspotUserLimits(string $name, ?int $limitBytesTotal = null, ?int $limitUptimeSeconds = null): void
    {
        throw new BadMethodCallException('TP-Link Cloud does not expose hotspot user limits.');
    }

    public function setHotspotUserSpeed(string $name, ?float $upMbps, ?float $downMbps): void
    {
        throw new BadMethodCallException('TP-Link Cloud does not expose hotspot rate limiting.');
    }

    public function setHotspotUserPassword(string $name, string $password): void
    {
        throw new BadMethodCallException('TP-Link Cloud does not expose hotspot user passwords.');
    }

    public function disableHotspotUser(string $name): void
    {
        throw new BadMethodCallException('TP-Link Cloud does not expose hotspot user blocking.');
    }

    public function enableHotspotUser(string $name): void
    {
        throw new BadMethodCallException('TP-Link Cloud does not expose hotspot user enabling.');
    }

    public function removeHotspotUser(string $name): void
    {
        throw new BadMethodCallException('TP-Link Cloud does not expose hotspot user removal.');
    }

    public function kickSession(string $user, ?string $mac = null): void
    {
        throw new BadMethodCallException('TP-Link Cloud does not expose session kicking.');
    }

    public function disconnect(): void
    {
    }
}