@extends('layouts.app')

@section('title', 'Backup & Restore')
@section('breadcrumb', 'Backup & Restore')

@php
    $formatBytes = function (int $bytes): string {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2).' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    };
    $lastRun = $plan['last_run'] ? \Illuminate\Support\Carbon::parse($plan['last_run']) : null;
@endphp

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Backup &amp; Restore</div>
        <div class="page-subtitle">Back up your database and files, and schedule automatic backups.</div>
    </div>
    <div class="page-actions">
        <form method="POST" action="{{ route('settings.backup-restore.run') }}" style="display:inline;">
            @csrf
            <input type="hidden" name="type" value="both">
            <button type="submit" class="btn btn-primary"><i class="fas fa-cloud-arrow-up"></i> Back Up Everything</button>
        </form>
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success mb-12"><i class="fas fa-circle-check"></i> {{ session('status') }}</div>
@endif

@error('backup')
    <div class="alert alert-error mb-12"><i class="fas fa-circle-exclamation"></i> {{ $message }}</div>
@enderror

<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue"><i class="fas fa-box-archive"></i></div>
        <div class="stat-label">Backups Stored</div>
        <div class="stat-value">{{ count($backups) }}</div>
        <div class="stat-change">Archives in storage</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon purple"><i class="fas fa-hard-drive"></i></div>
        <div class="stat-label">Storage Used</div>
        <div class="stat-value">{{ $formatBytes((int) $totalSize) }}</div>
        <div class="stat-change">Total archive size</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-clock-rotate-left"></i></div>
        <div class="stat-label">Last Backup</div>
        <div class="stat-value">{{ $lastRun ? $lastRun->diffForHumans() : 'Never' }}</div>
        <div class="stat-change">{{ $lastRun ? $lastRun->format('M d, Y H:i') : 'No runs yet' }}</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-icon yellow"><i class="fas fa-calendar-day"></i></div>
        <div class="stat-label">Next Scheduled</div>
        <div class="stat-value">{{ $plan['enabled'] && $nextRunAt ? $nextRunAt->format('H:i') : 'Off' }}</div>
        <div class="stat-change">{{ $plan['enabled'] && $nextRunAt ? $nextRunAt->format('D, M d') : 'Plan disabled' }}</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Run a Backup Now</div>
            <div class="card-subtitle">Create an on-demand database dump, file archive, or both.</div>
        </div>
    </div>
    <div class="flex gap-8" style="flex-wrap:wrap;">
        <form method="POST" action="{{ route('settings.backup-restore.run') }}" style="display:inline;">
            @csrf
            <input type="hidden" name="type" value="database">
            <button type="submit" class="btn btn-secondary"><i class="fas fa-database"></i> Backup Database</button>
        </form>
        <form method="POST" action="{{ route('settings.backup-restore.run') }}" style="display:inline;">
            @csrf
            <input type="hidden" name="type" value="files">
            <button type="submit" class="btn btn-secondary"><i class="fas fa-folder-open"></i> Backup Files</button>
        </form>
        <form method="POST" action="{{ route('settings.backup-restore.run') }}" style="display:inline;">
            @csrf
            <input type="hidden" name="type" value="both">
            <button type="submit" class="btn btn-primary"><i class="fas fa-cloud-arrow-up"></i> Backup Database &amp; Files</button>
        </form>
    </div>
</div>

<div class="card" style="max-width:760px;">
    <div class="card-header">
        <div>
            <div class="card-title">Backup Plan</div>
            <div class="card-subtitle">Automate backups and control how many archives are kept.</div>
        </div>
    </div>

    <form method="POST" action="{{ route('settings.backup-restore.plan') }}">
        @csrf

        <div class="mb-12">
            <label class="form-label" style="display:flex;align-items:center;gap:8px;">
                <input type="checkbox" name="enabled" value="1" @checked($plan['enabled'])>
                Enable scheduled backups
            </label>
        </div>

        <div class="grid-2">
            <div class="mb-12">
                <label class="form-label">Frequency</label>
                <select class="form-control" name="schedule">
                    <option value="hourly" @selected($plan['schedule'] === 'hourly')>Hourly</option>
                    <option value="daily" @selected($plan['schedule'] === 'daily')>Daily</option>
                    <option value="weekly" @selected($plan['schedule'] === 'weekly')>Weekly</option>
                    <option value="monthly" @selected($plan['schedule'] === 'monthly')>Monthly</option>
                </select>
            </div>
            <div class="mb-12">
                <label class="form-label">Run At</label>
                <input class="form-control" type="time" name="time" value="{{ $plan['time'] }}">
            </div>
            <div class="mb-12">
                <label class="form-label">Day (weekly plans)</label>
                <select class="form-control" name="day">
                    @foreach (['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $index => $dayName)
                        <option value="{{ $index }}" @selected((int) $plan['day'] === $index)>{{ $dayName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-12">
                <label class="form-label">Keep Last (retention)</label>
                <input class="form-control" type="number" min="1" max="365" name="retention" value="{{ $plan['retention'] }}">
            </div>
        </div>

        <div class="grid-2">
            <div class="mb-12">
                <label class="form-label" style="display:flex;align-items:center;gap:8px;">
                    <input type="checkbox" name="include_database" value="1" @checked($plan['include_database'])>
                    Include database
                </label>
            </div>
            <div class="mb-12">
                <label class="form-label" style="display:flex;align-items:center;gap:8px;">
                    <input type="checkbox" name="include_files" value="1" @checked($plan['include_files'])>
                    Include files
                </label>
            </div>
        </div>

        <div class="mb-12">
            <label class="form-label">Paths to include</label>
            <textarea class="form-control" name="paths" rows="3" placeholder="One path per line. Leave blank to use the default application storage.">{{ \App\Models\Setting::get('backup.paths') }}</textarea>
        </div>

        <button type="submit" class="btn btn-primary"><i class="fas fa-floppy-disk"></i> Save Plan</button>
    </form>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="card-header" style="padding:20px 20px 0;">
        <div>
            <div class="card-title">Stored Backups</div>
            <div class="card-subtitle">Download or remove existing archives.</div>
        </div>
    </div>
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead>
                <tr>
                    <th>File</th>
                    <th>Type</th>
                    <th>Size</th>
                    <th>Created</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($backups as $backup)
                    <tr>
                        <td><i class="fas {{ $backup['type'] === 'files' ? 'fa-file-zipper' : 'fa-database' }}"></i> {{ $backup['name'] }}</td>
                        <td>
                            <span class="badge {{ $backup['type'] === 'files' ? 'badge-purple' : 'badge-blue' }}">
                                {{ $backup['type'] === 'files' ? 'Files' : 'Database' }}
                            </span>
                        </td>
                        <td>{{ $formatBytes($backup['size']) }}</td>
                        <td>{{ \Illuminate\Support\Carbon::createFromTimestamp($backup['modified'])->format('M d, Y H:i') }}</td>
                        <td class="text-right">
                            <x-table-actions :label="'Actions for '.$backup['name']">
                                <a href="{{ route('settings.backup-restore.download', ['file' => $backup['name']]) }}" class="btn btn-secondary btn-sm"><i class="fas fa-download"></i> Download</a>
                                <form method="POST" action="{{ route('settings.backup-restore.destroy', ['file' => $backup['name']]) }}" data-confirm="Delete backup {{ $backup['name'] }}?" data-confirm-title="Delete backup" data-confirm-ok="Delete" data-confirm-danger>
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i> Delete</button>
                                </form>
                            </x-table-actions>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align:center;color:var(--text-muted);padding:24px;">No backups yet. Run a backup to create the first archive.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
