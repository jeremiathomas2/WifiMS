<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

class BackupDatabase extends Command
{
    protected $signature = 'backup:database';

    protected $description = 'Dump the application database to storage/app/backups';

    public function handle(): int
    {
        $connection = config('database.default');
        $config = config("database.connections.{$connection}");

        if (($config['driver'] ?? null) !== 'mysql') {
            $this->error('Only MySQL backups are supported.');

            return self::FAILURE;
        }

        $filename = 'backup-'.now()->format('Y-m-d-His').'.sql';
        $path = Storage::disk('local')->path('backups');

        if (! is_dir($path)) {
            mkdir($path, 0755, true);
        }

        $dump = config('database.backup_binary', 'mysqldump');

        $command = array_filter([
            $dump,
            '--host='.$config['host'],
            '--port='.$config['port'],
            '--user='.$config['username'],
            $config['password'] !== '' ? '--password='.$config['password'] : null,
            $config['database'],
        ]);

        $process = new Process($command);
        $process->setTimeout(120);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Backup failed: '.$process->getErrorOutput());
        }

        file_put_contents($path.DIRECTORY_SEPARATOR.$filename, $process->getOutput());

        $this->info("Database backed up to storage/app/backups/{$filename}");

        return self::SUCCESS;
    }
}
