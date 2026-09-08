<?php

namespace App\Console\Commands;

use App\Services\Mikrotik\HotspotService;
use Illuminate\Console\Command;

class CaptureUsageSnapshots extends Command
{
    protected $signature = 'usage:snapshot';

    protected $description = 'Capture per-subscriber traffic usage from all routers';

    public function handle(HotspotService $hotspot): int
    {
        ['routers' => $routers, 'stored' => $stored] = $hotspot->captureActiveUsage();

        $this->info("Usage snapshots: {$stored} stored across {$routers} router(s).");

        return self::SUCCESS;
    }
}