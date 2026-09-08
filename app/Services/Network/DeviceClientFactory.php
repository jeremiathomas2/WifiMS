<?php

namespace App\Services\Network;

use App\Models\Router;
use BadMethodCallException;

class DeviceClientFactory
{
    public const CATALOGUE = 'unknown';

    public function for(Router $router): NetworkDeviceClient
    {
        return match ($router->vendor) {
            'tplink_omada' => new TplinkOmadaDevice($router),
            'tplink_cloud' => new TplinkCloudDevice($router),
            self::CATALOGUE => new CatalogueDevice($router),
            default => new MikrotikNetworkDevice($router),
        };
    }

    public function supportsManagement(Router $router): bool
    {
        return in_array($router->vendor, Router::manageableVendors(), true);
    }

    public function supportsMonitoring(Router $router): bool
    {
        return in_array($router->vendor, Router::monitorableVendors(), true);
    }

    /**
     * @throws BadMethodCallException
     */
    public function unsupported(string $operation, string $vendor): void
    {
        throw new BadMethodCallException(sprintf(
            '%s drivers do not support %s on this device type.',
            ucfirst($vendor),
            $operation,
        ));
    }
}