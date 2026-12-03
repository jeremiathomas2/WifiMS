<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

class BackupDatabase extends Command
{
    protected $signature = 'backup:database';

    protected $description = 'Dump the application database (gzipped) to storage/app/backups and prune old backups';

    protected int $pruneRetainFiles = 14;

    public function handle(): int
    {
        if (env('DB_BACKUP_RETENTION') !== null) {
            $this->pruneRetainFiles = max(1, (int) env('DB_BACKUP_RETENTION'));
        }

        $connection = config('database.default');
        $config = config("database.connections.{$connection}");

        if (($config['driver'] ?? null) !== 'mysql') {
            $this->error('Only MySQL backups are supported.');

            return self::FAILURE;
        }

        $path = Storage::disk('local')->path('backups');

        if (! is_dir($path)) {
            mkdir($path, 0755, true);
        }

        $dump = config('database.backup_binary') ?: 'mysqldump';

        $command = array_filter([
            $dump,
            '--single-transaction',
            '--quick',
            '--no-tablespaces',
            '--host='.$config['host'],
            '--port='.$config['port'],
            '--user='.$config['username'],
            $config['password'] !== '' ? '--password='.$config['password'] : null,
            $config['database'],
        ]);

        $process = new Process($command);
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Backup failed: '.$process->getErrorOutput());
        }

        $sql = $process->getOutput();

        if (trim($sql) === '') {
            throw new RuntimeException('Backup produced an empty dump.');
        }

        $filename = 'backup-'.now()->format('Y-m-d-His').'.sql.gz';
        file_put_contents($path.DIRECTORY_SEPARATOR.$filename, gzencode($sql, 9));

        $this->prune();
        $this->checkDisk($path);

        $this->info("Database backed up to storage/app/backups/{$filename}");

        return self::SUCCESS;
    }

    public function setPruneRetainFiles(int $count): self
    {
        $this->pruneRetainFiles = $count;

        return $this;
    }

    public function prune(): void
    {
        $disk = Storage::disk('local');
        $files = collect($disk->files('backups'))
            ->filter(fn (string $file) => str_starts_with(basename($file), 'backup-'))
            ->sort()
            ->values();

        foreach ($files->slice(0, max(0, $files->count() - $this->pruneRetainFiles)) as $old) {
            $disk->delete($old);
            $this->writeln("Pruned {$old}");
        }
    }

    private function writeln(string $line): void
    {
        if ($this->output !== null) {
            $this->output->writeln($line);
        }
    }

    protected function checkDisk(string $path): void
    {
        $bytes = 0;
        foreach (glob($path.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
            $bytes += (int) filesize($file);
        }

        if ($bytes > 0) {
            $this->writeln(sprintf('Backup directory size: %.1f MB', $bytes / 1024 / 1024));
        }
    }
}