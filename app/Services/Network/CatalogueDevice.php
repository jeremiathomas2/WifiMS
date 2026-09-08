<?php

namespace App\Services\Network;

use App\Models\Router;
use BadMethodCallException;

/**
 * Fallback driver for devices whose management interface is not yet known
 * ('unknown' vendor). Stores catalogue details entered manually and never
 * issues commands against the hardware.
 */
class CatalogueDevice implements NetworkDeviceClient
{
    public function __construct(private readonly Router $router)
    {
    }

    public function systemInfo(): array
    {
        return [
            'vendor' => 'unknown',
            'model' => $this->router->model_name,
            'serial' => $this->router->serial_number,
            'version' => $this->router->version,
            'note' => 'Set the vendor once the management interface is identified.',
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
        throw new BadMethodCallException('Catalogue devices do not support hotspot management.');
    }

    public function setHotspotUserLimits(string $name, ?int $limitBytesTotal = null, ?int $limitUptimeSeconds = null): void
    {
        throw new BadMethodCallException('Catalogue devices do not support hotspot management.');
    }

    public function setHotspotUserSpeed(string $name, ?float $upMbps, ?float $downMbps): void
    {
        throw new BadMethodCallException('Catalogue devices do not support hotspot management.');
    }

    public function setHotspotUserPassword(string $name, string $password): void
    {
        throw new BadMethodCallException('Catalogue devices do not support hotspot management.');
    }

    public function disableHotspotUser(string $name): void
    {
        throw new BadMethodCallException('Catalogue devices do not support hotspot management.');
    }

    public function enableHotspotUser(string $name): void
    {
        throw new BadMethodCallException('Catalogue devices do not support hotspot management.');
    }

    public function removeHotspotUser(string $name): void
    {
        throw new BadMethodCallException('Catalogue devices do not support hotspot management.');
    }

    public function kickSession(string $user, ?string $mac = null): void
    {
        throw new BadMethodCallException('Catalogue devices do not support session management.');
    }

    public function disconnect(): void
    {
    }
}