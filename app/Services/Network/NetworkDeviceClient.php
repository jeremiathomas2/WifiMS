<?php

namespace App\Services\Network;

/**
 * Common contract across management backends (MikroTik RouterOS, TP-Link
 * Omada controller, TP-Link Cloud, hand-entered catalogue devices).
 *
 * Implementations that cannot perform an operation must throw a
 * BadMethodCallException so callers can degrade gracefully per vendor.
 */
interface NetworkDeviceClient
{
    /**
     * @return array<string, string|float|int|null>
     */
    public function systemInfo(): array;

    /**
     * @return array<int, array<string, string|int|float|null>>
     */
    public function accessPoints(): array;

    /**
     * @return array<int, array<string, string|int|float|null>>
     */
    public function activeSessions(): array;

    /**
     * @return array<int, array<string, string>>
     */
    public function hotspotUsers(): array;

    public function addHotspotUser(
        string $name,
        string $password,
        string $profile,
        ?int $limitBytesTotal = null,
        ?int $limitUptimeSeconds = null,
    ): void;

    public function setHotspotUserLimits(string $name, ?int $limitBytesTotal = null, ?int $limitUptimeSeconds = null): void;

    public function setHotspotUserSpeed(string $name, ?float $upMbps, ?float $downMbps): void;

    public function setHotspotUserPassword(string $name, string $password): void;

    public function disableHotspotUser(string $name): void;

    public function enableHotspotUser(string $name): void;

    public function removeHotspotUser(string $name): void;

    public function kickSession(string $user, ?string $mac = null): void;

    public function disconnect(): void;
}