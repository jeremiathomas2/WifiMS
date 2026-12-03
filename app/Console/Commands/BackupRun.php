<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupService;
use Illuminate\Console\Command;

class BackupRun extends Command
{
    protected $signature = 'backup:run
        {--database : Back up the database}
        {--files : Back up application files}
        {--force : Run now even when the plan is disabled or not yet due}
        {--keep= : Number of archives to retain per group}';

    protected $description = 'Run the configured backup plan (database and/or files)';

    public function handle(BackupService $service): int
    {
        $plan = $service->plan();

        if (! $this->option('force')) {
            if (! $plan['enabled']) {
                $this->info('Backup plan is disabled.');

                return self::SUCCESS;
            }

            if (! $service->isDue()) {
                $this->info('Backup plan is not due yet.');

                return self::SUCCESS;
            }
        }

        $explicit = $this->option('database') || $this->option('files');
        $database = $explicit ? (bool) $this->option('database') : $plan['include_database'];
        $files = $explicit ? (bool) $this->option('files') : $plan['include_files'];

        $created = [];
        $failed = false;

        if ($database) {
            try {
                $created[] = $service->backupDatabase();
                $this->info('Database backed up.');
            } catch (\Throwable $e) {
                $failed = true;
                $this->error('Database backup failed: '.$e->getMessage());
            }
        }

        if ($files) {
            try {
                $created[] = $service->backupFiles();
                $this->info('Files backed up.');
            } catch (\Throwable $e) {
                $failed = true;
                $this->error('File backup failed: '.$e->getMessage());
            }
        }

        if ($created === [] && ! $failed) {
            $this->warn('Nothing to back up: no targets were selected.');

            return self::SUCCESS;
        }

        $keep = $this->option('keep') !== null
            ? max(1, (int) $this->option('keep'))
            : $plan['retention'];

        foreach ($service->prune($keep) as $pruned) {
            $this->line("Pruned {$pruned}");
        }

        if ($created !== []) {
            $service->recordRun();
            $this->info('Created: '.implode(', ', $created));
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
