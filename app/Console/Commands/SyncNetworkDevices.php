<?php

namespace App\Console\Commands;

use App\Services\Network\NetworkDeviceService;
use Illuminate\Console\Command;

class SyncNetworkDevices extends Command
{
    protected $signature = 'network:sync';

    protected $description = 'Refresh system info and access-point inventory for every registered device';

    public function handle(NetworkDeviceService $service): int
    {
        $results = $service->syncAll();

        $ok = count(array_filter($results, fn (string $r) => $r === 'ok'));
        $failed = count($results) - $ok;

        if ($results === []) {
            $this->info('No devices registered.');
        } else {
            $this->info("Synced {$ok} device(s), {$failed} failed.");
        }

        return $failed > 0 && $ok === 0 ? self::FAILURE : self::SUCCESS;
    }
}