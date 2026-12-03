<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupService;
use Illuminate\Console\Command;

class BackupFiles extends Command
{
    protected $signature = 'backup:files
        {--path=* : Files or directories to include (defaults to the backup plan paths)}
        {--keep= : Number of file archives to retain}';

    protected $description = 'Archive application files into a zip in storage/app/backups and prune old archives';

    public function handle(BackupService $service): int
    {
        try {
            $file = $service->backupFiles($this->option('path') ?: null);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $keep = $this->option('keep') !== null
            ? max(1, (int) $this->option('keep'))
            : $service->plan()['retention'];

        foreach ($service->prune($keep) as $pruned) {
            $this->line("Pruned {$pruned}");
        }

        $this->info("Files backed up to storage/app/backups/{$file}");

        return self::SUCCESS;
    }
}
