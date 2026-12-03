<?php

namespace App\Services\Backup;

use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

/**
 * Creates and manages database and file backups.
 *
 * Backups are written to the "backups" folder on the local disk and pruned
 * according to the retention count stored in the backup plan settings.
 */
class BackupService
{
    public const DB_PREFIX = 'db-';

    public const FILES_PREFIX = 'files-';

    /** Prefix used by the legacy backup:database command. */
    public const LEGACY_PREFIX = 'backup-';

    public function disk()
    {
        return Storage::disk('local');
    }

    public function directory(): string
    {
        $path = $this->disk()->path('backups');

        if (! is_dir($path)) {
            mkdir($path, 0755, true);
        }

        return $path;
    }

    /**
     * Read the persisted backup plan, falling back to sensible defaults.
     *
     * @return array<string, mixed>
     */
    public function plan(): array
    {
        return [
            'enabled' => (bool) filter_var(Setting::get('backup.enabled', '1'), FILTER_VALIDATE_BOOLEAN),
            'schedule' => (string) Setting::get('backup.schedule', 'daily'),
            'time' => (string) Setting::get('backup.time', '02:30'),
            'day' => (int) Setting::get('backup.day', 1),
            'retention' => max(1, (int) Setting::get('backup.retention', 14)),
            'include_database' => (bool) filter_var(Setting::get('backup.include_database', '1'), FILTER_VALIDATE_BOOLEAN),
            'include_files' => (bool) filter_var(Setting::get('backup.include_files', '1'), FILTER_VALIDATE_BOOLEAN),
            'paths' => $this->paths(),
            'last_run' => Setting::get('backup.last_run_at'),
        ];
    }

    /**
     * @return list<string>
     */
    public function paths(): array
    {
        $raw = (string) Setting::get('backup.paths', '');
        $parts = preg_split('/[\r\n,]+/', $raw) ?: [];
        $parts = array_values(array_filter(array_map('trim', $parts)));

        return $parts ?: $this->defaultPaths();
    }

    /**
     * @return list<string>
     */
    public function defaultPaths(): array
    {
        return array_values(array_filter([storage_path('app')], 'is_dir'));
    }

    /**
     * Dump the database to a compressed file and return the file name.
     */
    public function backupDatabase(): string
    {
        $connection = config('database.default');
        $config = config("database.connections.{$connection}", []);
        $driver = $config['driver'] ?? null;

        [$contents, $extension] = match ($driver) {
            'mysql', 'mariadb' => [$this->dumpMysql($config), '.sql.gz'],
            'sqlite' => [$this->dumpSqlite($config), '.sqlite.gz'],
            default => throw new RuntimeException(
                "Database driver [{$driver}] is not supported for backups."
            ),
        };

        $filename = self::DB_PREFIX.now()->format('Y-m-d-His').$extension;

        if (file_put_contents($this->directory().DIRECTORY_SEPARATOR.$filename, gzencode($contents, 9)) === false) {
            throw new RuntimeException('Unable to write the database backup file.');
        }

        return $filename;
    }

    /**
     * Archive the given (or configured) paths into a zip file and return its name.
     *
     * @param  list<string>|null  $paths
     */
    public function backupFiles(?array $paths = null): string
    {
        $paths = $paths ?: $this->paths();
        $filename = self::FILES_PREFIX.now()->format('Y-m-d-His').'.zip';
        $target = $this->directory().DIRECTORY_SEPARATOR.$filename;

        $zip = new ZipArchive();
        if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create the file backup archive.');
        }

        $added = 0;
        foreach ($paths as $path) {
            $path = rtrim((string) $path, "/\\");

            if ($path === '' || $this->isExcluded($path)) {
                continue;
            }

            if (is_file($path)) {
                $added += (int) $zip->addFile($path, basename($path));
                continue;
            }

            if (is_dir($path)) {
                $added += $this->addTree($zip, $path, basename($path));
            }
        }

        $zip->close();

        if ($added === 0) {
            @unlink($target);

            throw new RuntimeException('No files were found to back up.');
        }

        return $filename;
    }

    /**
     * Remove the oldest archives so that only $keep files remain per group.
     *
     * @return list<string> The paths that were deleted.
     */
    public function prune(int $keep): array
    {
        $keep = max(1, $keep);
        $deleted = [];

        foreach ([self::DB_PREFIX, self::FILES_PREFIX, self::LEGACY_PREFIX] as $prefix) {
            $files = collect($this->disk()->files('backups'))
                ->filter(fn (string $file) => str_starts_with(basename($file), $prefix))
                ->sort()
                ->values();

            foreach ($files->slice(0, max(0, $files->count() - $keep)) as $old) {
                $this->disk()->delete($old);
                $deleted[] = $old;
            }
        }

        return $deleted;
    }

    /**
     * List existing backup archives with metadata, newest first.
     *
     * @return list<array{name: string, size: int, modified: int, type: string}>
     */
    public function list(): array
    {
        $prefixes = [self::DB_PREFIX, self::FILES_PREFIX, self::LEGACY_PREFIX];

        return collect($this->disk()->files('backups'))
            ->filter(function (string $file) use ($prefixes) {
                foreach ($prefixes as $prefix) {
                    if (str_starts_with(basename($file), $prefix)) {
                        return true;
                    }
                }

                return false;
            })
            ->map(fn (string $file) => [
                'name' => basename($file),
                'size' => (int) $this->disk()->size($file),
                'modified' => (int) $this->disk()->lastModified($file),
                'type' => str_starts_with(basename($file), self::FILES_PREFIX) ? 'files' : 'database',
            ])
            ->sortByDesc('modified')
            ->values()
            ->all();
    }

    public function delete(string $name): bool
    {
        $name = basename($name);

        if ($name === '' || str_contains($name, '..')) {
            return false;
        }

        if (! $this->disk()->exists('backups/'.$name)) {
            return false;
        }

        return $this->disk()->delete('backups/'.$name);
    }

    public function recordRun(): void
    {
        Setting::set('backup.last_run_at', now()->toDateTimeString(), 'backup');
    }

    /**
     * Determine whether the plan is enabled and a run is due.
     */
    public function isDue(?Carbon $now = null): bool
    {
        $plan = $this->plan();

        if (! $plan['enabled']) {
            return false;
        }

        $now = $now ?: now();
        $dueAt = $this->dueAt($now);
        $last = $plan['last_run'] ? Carbon::parse((string) $plan['last_run']) : null;

        return $now->greaterThanOrEqualTo($dueAt) && (! $last || $last->lessThan($dueAt));
    }

    /**
     * When the next scheduled run should occur.
     */
    public function nextRunAt(?Carbon $now = null): ?Carbon
    {
        $plan = $this->plan();

        if (! $plan['enabled']) {
            return null;
        }

        $now = $now ?: now();
        $dueAt = $this->dueAt($now);

        if ($now->lessThan($dueAt)) {
            return $dueAt;
        }

        return match ($plan['schedule']) {
            'hourly' => $dueAt->copy()->addHour(),
            'weekly' => $dueAt->copy()->addWeek(),
            'monthly' => $dueAt->copy()->addMonthNoOverflow(),
            default => $dueAt->copy()->addDay(),
        };
    }

    private function dueAt(Carbon $now): Carbon
    {
        $plan = $this->plan();
        $time = $plan['time'] ?: '02:30';

        return match ($plan['schedule']) {
            'hourly' => $now->copy()->startOfHour(),
            'weekly' => $now->copy()->startOfWeek()->addDays($plan['day'])->setTimeFromTimeString($time),
            'monthly' => $now->copy()->startOfMonth()->setTimeFromTimeString($time),
            default => $now->copy()->startOfDay()->setTimeFromTimeString($time),
        };
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function dumpMysql(array $config): string
    {
        $binary = $this->mysqlBinary();

        $command = array_filter([
            $binary,
            '--single-transaction',
            '--quick',
            '--no-tablespaces',
            '--host='.($config['host'] ?? '127.0.0.1'),
            '--port='.($config['port'] ?? '3306'),
            '--user='.($config['username'] ?? 'root'),
            ! empty($config['password']) ? '--password='.$config['password'] : null,
            $config['database'] ?? '',
        ]);

        $process = new Process($command, null, $this->processEnvironment());
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Backup failed: '.trim($process->getErrorOutput() ?: $process->getOutput()));
        }

        $sql = $process->getOutput();

        if (trim($sql) === '') {
            throw new RuntimeException('Backup produced an empty dump.');
        }

        return $sql;
    }

    /**
     * Build the environment for the mysqldump subprocess.
     *
     * Web SAPIs (PHP-FPM/CGI) drop system variables such as SystemRoot from
     * the environment Symfony Process forwards to children, which stops
     * Winsock from initialising in the child ("Can't create TCP/IP socket",
     * MySQL error 2004 / Winsock 10106). Passing these values explicitly
     * keeps the dump working when the backup is triggered from the browser.
     *
     * @return array<string, string>
     */
    private function processEnvironment(): array
    {
        $keys = [
            'SystemRoot', 'windir', 'SystemDrive', 'COMSPEC', 'PATHEXT', 'PATH',
            'TEMP', 'TMP', 'NUMBER_OF_PROCESSORS', 'PROCESSOR_ARCHITECTURE',
            'USERPROFILE', 'APPDATA', 'LOCALAPPDATA', 'HOMEDRIVE', 'HOMEPATH',
            'USERNAME', 'PROGRAMDATA',
        ];

        $env = [];

        foreach ($keys as $key) {
            $value = getenv($key);

            if (is_string($value) && $value !== '') {
                $env[$key] = $value;
            }
        }

        if (empty($env['SystemRoot'])) {
            $env['SystemRoot'] = 'C:\\Windows';
        }

        if (empty($env['windir'])) {
            $env['windir'] = $env['SystemRoot'];
        }

        return $env;
    }

    /**
     * Locate a usable mysqldump executable.
     *
     * The binary is often missing from the PATH on Windows development
     * stacks (Laragon, XAMPP, WAMP), so common install locations are probed
     * before falling back to the bare command name.
     */
    private function mysqlBinary(): string
    {
        $configured = config('database.backup_binary');

        if (is_string($configured) && trim($configured) !== '') {
            return $configured;
        }

        foreach ($this->mysqlBinaryCandidates() as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return 'mysqldump';
    }

    /**
     * @return list<string>
     */
    private function mysqlBinaryCandidates(): array
    {
        $binary = DIRECTORY_SEPARATOR === '\\' ? 'mysqldump.exe' : 'mysqldump';

        $patterns = DIRECTORY_SEPARATOR === '\\'
            ? [
                dirname(base_path(), 2).'\\bin\\mysql\\mysql-*\\bin\\'.$binary,
                'C:\\laragon\\bin\\mysql\\mysql-*\\bin\\'.$binary,
                'C:\\xampp\\mysql\\bin\\'.$binary,
                'C:\\wamp64\\bin\\mysql\\mysql*\\bin\\'.$binary,
                'C:\\Program Files\\MySQL\\MySQL Server *\\bin\\'.$binary,
                'C:\\Program Files\\MariaDB *\\bin\\'.$binary,
            ]
            : [
                '/usr/bin/'.$binary,
                '/usr/local/bin/'.$binary,
                '/usr/local/mysql/bin/'.$binary,
            ];

        $candidates = [];

        foreach ($patterns as $pattern) {
            foreach (glob($pattern) ?: [] as $match) {
                $candidates[] = $match;
            }
        }

        // Prefer the most recent version when several are installed.
        rsort($candidates);

        return array_values(array_unique($candidates));
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function dumpSqlite(array $config): string
    {
        $database = (string) ($config['database'] ?? '');

        if ($database === '' || $database === ':memory:' || ! is_file($database)) {
            throw new RuntimeException('SQLite in-memory databases cannot be backed up.');
        }

        $contents = file_get_contents($database);

        if ($contents === false || $contents === '') {
            throw new RuntimeException('Backup produced an empty database file.');
        }

        return $contents;
    }

    private function addTree(ZipArchive $zip, string $root, string $prefix): int
    {
        $count = 0;
        $root = rtrim($root, "/\\");

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST,
        );

        foreach ($iterator as $file) {
            /** @var \SplFileInfo $file */
            $pathname = $file->getPathname();

            if ($this->isExcluded($pathname) || $file->isLink() === true) {
                continue;
            }

            $local = $prefix.'/'.ltrim(str_replace('\\', '/', substr($pathname, strlen($root))), '/');

            if ($file->isDir()) {
                $zip->addEmptyDir($local);
                continue;
            }

            if ($zip->addFile($pathname, $local)) {
                $count++;
            }
        }

        return $count;
    }

    private function isExcluded(string $path): bool
    {
        $backupDir = realpath($this->directory());
        $target = realpath($path);

        return $backupDir !== false
            && $target !== false
            && ($target === $backupDir || str_starts_with($target, $backupDir.DIRECTORY_SEPARATOR));
    }
}
