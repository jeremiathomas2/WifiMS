@extends('layouts.app')

@section('title', 'Backup & Restore')
@section('breadcrumb', 'Backup & Restore')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Backup & Restore</div>
        <div class="page-subtitle">Schedule exports and validate recovery readiness.</div>
    </div>
</div>

<div class="card" style="max-width:640px;">
    <div class="card-header">
        <div>
            <div class="card-title">Database Backup</div>
            <div class="card-subtitle">Export the current application database.</div>
        </div>
    </div>
    <p class="card-subtitle mb-12">Runs the built-in <code>mysqldump</code> for MySQL and stores the file under <code>storage/app/backups</code>. Schedule it with the <code>backup:database</code> command in the scheduler.</p>

    @if (session('status'))
        <div class="alert alert-success mb-12"><i class="fas fa-circle-check"></i> {{ session('status') }}</div>
    @endif

    @error('backup')
        <div class="alert alert-error mb-12"><i class="fas fa-circle-exclamation"></i> {{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('settings.backup-restore.run') }}">
        @csrf
        <button type="submit" class="btn btn-primary"><i class="fas fa-database"></i> Run Backup Now</button>
    </form>
</div>
@endsection
