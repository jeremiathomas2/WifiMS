<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\Backup\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_backup_files_command_creates_zip_archive(): void
    {
        Storage::fake('local');
        $disk = Storage::disk('local');
        $disk->makeDirectory('source/nested');
        $disk->put('source/hello.txt', 'hello world');
        $disk->put('source/nested/inner.txt', 'inner content');

        $this->artisan('backup:files', ['--path' => [$disk->path('source')]])->assertExitCode(0);

        $archives = collect($disk->files('backups'))->filter(fn (string $f) => str_ends_with($f, '.zip'));
        $this->assertCount(1, $archives);

        $zipPath = $disk->path($archives->first());
        $this->assertFileExists($zipPath);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zipPath) === true);
        $this->assertNotFalse($zip->locateName('source/hello.txt'));
        $this->assertNotFalse($zip->locateName('source/nested/inner.txt'));
        $zip->close();
    }

    public function test_backup_files_command_prunes_old_archives(): void
    {
        Storage::fake('local');
        $disk = Storage::disk('local');
        $disk->makeDirectory('source');
        $disk->put('source/file.txt', 'data');

        foreach (['files-2026-01-01-010000.zip', 'files-2026-01-02-010000.zip'] as $old) {
            $disk->put('backups/'.$old, 'dummy');
        }

        $this->artisan('backup:files', ['--path' => [$disk->path('source')], '--keep' => 2])
            ->assertExitCode(0);

        $files = collect($disk->files('backups'))->filter(fn (string $f) => str_starts_with(basename($f), 'files-'));
        $this->assertCount(2, $files);
        $this->assertFalse($files->contains('backups/files-2026-01-01-010000.zip'));
    }

    public function test_backup_database_supports_sqlite_files(): void
    {
        Storage::fake('local');
        $disk = Storage::disk('local');
        $disk->makeDirectory('database');
        $disk->put('database/app.sqlite', 'SQLite format 3');

        $original = config('database.default');

        try {
            config([
                'database.connections.backup_sqlite' => [
                    'driver' => 'sqlite',
                    'database' => $disk->path('database/app.sqlite'),
                ],
                'database.default' => 'backup_sqlite',
            ]);

            $file = (new BackupService())->backupDatabase();
        } finally {
            config(['database.default' => $original]);
        }

        $this->assertStringContainsString('sqlite.gz', $file);
        $this->assertTrue($disk->exists('backups/'.$file));
        $this->assertNotEmpty($disk->get('backups/'.$file));
    }

    public function test_backup_database_rejects_unsupported_driver(): void
    {
        $original = config('database.default');

        try {
            config([
                'database.connections.unsupported' => ['driver' => 'pgsql'],
                'database.default' => 'unsupported',
            ]);

            $this->expectException(RuntimeException::class);

            (new BackupService())->backupDatabase();
        } finally {
            config(['database.default' => $original]);
        }
    }

    public function test_backup_service_prunes_old_archives_per_group(): void
    {
        Storage::fake('local');
        $disk = Storage::disk('local');

        foreach ([
            'db-2026-01-01-020000.sql.gz',
            'db-2026-01-02-020000.sql.gz',
            'db-2026-01-03-020000.sql.gz',
            'files-2026-01-01-020000.zip',
            'files-2026-01-02-020000.zip',
        ] as $file) {
            $disk->put('backups/'.$file, 'dummy');
        }

        $deleted = (new BackupService())->prune(2);

        $remaining = collect($disk->files('backups'))->map(fn (string $f) => basename($f));
        $this->assertCount(4, $remaining);
        $this->assertFalse($remaining->contains('db-2026-01-01-020000.sql.gz'));
        $this->assertContains('db-2026-01-02-020000.sql.gz', $remaining->all());
        $this->assertContains('db-2026-01-03-020000.sql.gz', $remaining->all());
        $this->assertCount(1, $deleted);
    }

    public function test_backup_plan_settings_are_saved(): void
    {
        $this->actingAs($this->admin())
            ->post(route('settings.backup-restore.plan'), [
                'enabled' => '1',
                'schedule' => 'weekly',
                'time' => '03:15',
                'day' => 2,
                'retention' => 7,
                'include_database' => '1',
                'include_files' => '0',
                'paths' => "storage/app\n/srv/data",
            ])
            ->assertRedirect();

        $this->assertSame('1', (string) Setting::get('backup.enabled'));
        $this->assertSame('weekly', Setting::get('backup.schedule'));
        $this->assertSame('03:15', Setting::get('backup.time'));
        $this->assertSame('2', (string) Setting::get('backup.day'));
        $this->assertSame('7', (string) Setting::get('backup.retention'));
        $this->assertSame('0', (string) Setting::get('backup.include_files'));
        $this->assertSame("storage/app\n/srv/data", Setting::get('backup.paths'));
    }

    public function test_backup_plan_validation_rejects_bad_input(): void
    {
        $this->actingAs($this->admin())
            ->post(route('settings.backup-restore.plan'), [
                'schedule' => 'fortnightly',
                'time' => '99:99',
                'retention' => 0,
            ])
            ->assertSessionHasErrors(['schedule', 'time', 'retention']);
    }

    public function test_backup_page_lists_existing_archives(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('backups/db-2026-01-01-020000.sql.gz', 'x');
        Storage::disk('local')->put('backups/files-2026-01-01-020000.zip', 'y');

        $this->actingAs($this->admin())
            ->get(route('settings.backup-restore'))
            ->assertOk()
            ->assertSee('db-2026-01-01-020000.sql.gz')
            ->assertSee('files-2026-01-01-020000.zip')
            ->assertSee('Backup Plan');
    }

    public function test_backup_run_creates_files_through_the_controller(): void
    {
        Storage::fake('local');
        $disk = Storage::disk('local');
        $disk->makeDirectory('source');
        $disk->put('source/report.txt', 'report');

        Setting::set('backup.paths', $disk->path('source'), 'backup');

        $this->actingAs($this->admin())
            ->post(route('settings.backup-restore.run'), ['type' => 'files'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertNotEmpty($disk->files('backups'));
        $this->assertNotNull(Setting::get('backup.last_run_at'));
    }

    public function test_backup_can_be_downloaded_and_deleted(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('backups/db-2026-01-01-020000.sql.gz', 'payload');

        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('settings.backup-restore.download', ['file' => 'db-2026-01-01-020000.sql.gz']))
            ->assertOk();

        $this->actingAs($admin)
            ->delete(route('settings.backup-restore.destroy', ['file' => 'db-2026-01-01-020000.sql.gz']))
            ->assertRedirect();

        $this->assertFalse(Storage::disk('local')->exists('backups/db-2026-01-01-020000.sql.gz'));
    }

    public function test_backup_due_schedule_is_respected(): void
    {
        Setting::set('backup.enabled', '1', 'backup');
        Setting::set('backup.schedule', 'daily', 'backup');
        Setting::set('backup.time', '02:30', 'backup');

        $service = new BackupService();

        Setting::set('backup.last_run_at', '2026-05-05 02:00:00', 'backup');
        $this->assertTrue($service->isDue(Carbon::parse('2026-05-05 03:00:00')));

        $this->assertFalse($service->isDue(Carbon::parse('2026-05-05 02:00:00')));

        Setting::set('backup.last_run_at', '2026-05-05 02:45:00', 'backup');
        $this->assertFalse($service->isDue(Carbon::parse('2026-05-05 03:00:00')));

        Setting::set('backup.enabled', '0', 'backup');
        $this->assertFalse($service->isDue(Carbon::parse('2026-05-06 03:00:00')));
    }

    public function test_backup_run_command_skips_disabled_plan(): void
    {
        Setting::set('backup.enabled', '0', 'backup');

        $this->artisan('backup:run')
            ->expectsOutputToContain('Backup plan is disabled.')
            ->assertExitCode(0);
    }

    public function test_backup_run_command_creates_archives_with_force(): void
    {
        Storage::fake('local');
        $disk = Storage::disk('local');
        $disk->makeDirectory('source');
        $disk->put('source/data.txt', 'data');

        Setting::set('backup.paths', $disk->path('source'), 'backup');

        $this->artisan('backup:run', ['--files' => true, '--force' => true])
            ->assertExitCode(0);

        $this->assertNotEmpty($disk->files('backups'));
        $this->assertNotNull(Setting::get('backup.last_run_at'));
    }

    public function test_backup_page_requires_authentication(): void
    {
        $this->get(route('settings.backup-restore'))->assertRedirect(route('login'));
    }
}
