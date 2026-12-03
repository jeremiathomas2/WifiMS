<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingRequest;
use App\Models\Setting;
use App\Services\Backup\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SettingController extends Controller
{
    public function general(): View
    {
        return view('settings.general');
    }

    public function integrations(): View
    {
        return view('settings.integrations');
    }

    public function sms(): View
    {
        return view('settings.sms-gateway');
    }

    public function email(): View
    {
        return view('settings.email-notifications');
    }

    public function backup(BackupService $service): View
    {
        $backups = $service->list();

        return view('settings.backup-restore', [
            'plan' => $service->plan(),
            'backups' => $backups,
            'totalSize' => array_sum(array_column($backups, 'size')),
            'nextRunAt' => $service->nextRunAt(),
        ]);
    }

    public function backupRun(Request $request, BackupService $service): RedirectResponse
    {
        $type = (string) $request->input('type', 'both');
        $created = [];
        $errors = [];

        if (in_array($type, ['database', 'both'], true)) {
            try {
                $created[] = $service->backupDatabase();
            } catch (\Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }

        if (in_array($type, ['files', 'both'], true)) {
            try {
                $created[] = $service->backupFiles();
            } catch (\Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }

        $service->prune((int) $service->plan()['retention']);

        if ($created !== []) {
            $service->recordRun();
        }

        if ($errors !== []) {
            return back()->withErrors(['backup' => implode(' ', $errors)]);
        }

        return back()->with('status', 'Backup completed: '.implode(', ', $created));
    }

    public function backupPlan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'schedule' => ['required', 'in:hourly,daily,weekly,monthly'],
            'time' => ['required', 'date_format:H:i'],
            'day' => ['nullable', 'integer', 'between:0,6'],
            'retention' => ['required', 'integer', 'min:1', 'max:365'],
            'paths' => ['nullable', 'string'],
        ]);

        Setting::set('backup.enabled', $request->boolean('enabled') ? '1' : '0', 'backup');
        Setting::set('backup.schedule', $data['schedule'], 'backup');
        Setting::set('backup.time', $data['time'], 'backup');
        Setting::set('backup.day', (string) ($data['day'] ?? 1), 'backup');
        Setting::set('backup.retention', (string) $data['retention'], 'backup');
        Setting::set('backup.include_database', $request->boolean('include_database') ? '1' : '0', 'backup');
        Setting::set('backup.include_files', $request->boolean('include_files') ? '1' : '0', 'backup');
        Setting::set('backup.paths', (string) ($data['paths'] ?? ''), 'backup');

        return back()->with('status', 'Backup plan saved.');
    }

    public function backupDownload(string $file): BinaryFileResponse
    {
        $path = Storage::disk('local')->path('backups/'.basename($file));

        abort_unless(is_file($path), 404);

        return response()->download($path);
    }

    public function backupDelete(string $file, BackupService $service): RedirectResponse
    {
        $name = basename($file);

        if (! $service->delete($name)) {
            return back()->withErrors(['backup' => "Backup [{$name}] could not be found."]);
        }

        return back()->with('status', "Deleted {$name}.");
    }

    public function store(SettingRequest $request, string $group): RedirectResponse
    {
        foreach ($request->input('settings', []) as $key => $value) {
            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }

            Setting::set($key, $value, $group);
        }

        return back()->with('status', 'Settings saved.');
    }
}
