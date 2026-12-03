@extends('layouts.app')

@section('title', 'Walled Garden')
@section('breadcrumb', 'Walled Garden')

@section('content')
@php
    $enabled = collect($rows)->where('disabled', '!=', 'true')->count();
@endphp
<div class="page-header">
    <div>
        <div class="page-title">Walled Garden</div>
        <div class="page-subtitle">Live pre-login allowances from {{ $router?->name ?? 'the router' }}.</div>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-secondary btn-sm" onclick="location.reload()"><i class="fas fa-rotate"></i> Refresh</button>
    </div>
</div>

@if ($error)
    <div class="alert alert-warning"><i class="fas fa-triangle-exclamation"></i> {{ $error }}</div>
@endif

<div class="stats-grid">
    <div class="stat-card blue"><div class="stat-icon blue"><i class="fas fa-door-open"></i></div><div class="stat-label">Entries</div><div class="stat-value">{{ count($rows) }}</div><div class="stat-change">Live total</div></div>
    <div class="stat-card green"><div class="stat-icon green"><i class="fas fa-circle-check"></i></div><div class="stat-label">Enabled</div><div class="stat-value">{{ $enabled }}</div><div class="stat-change">Allowed resources</div></div>
    <div class="stat-card yellow"><div class="stat-icon yellow"><i class="fas fa-filter"></i></div><div class="stat-label">Scoped</div><div class="stat-value">{{ collect($rows)->filter(fn ($row) => ! empty($row['dst-host']))->count() }}</div><div class="stat-change">Host-specific rules</div></div>
    <div class="stat-card purple"><div class="stat-icon purple"><i class="fas fa-rotate"></i></div><div class="stat-label">Last Sync</div><div class="stat-value">{{ $synced_at ? $synced_at->format('H:i:s') : '—' }}</div><div class="stat-change">{{ $router?->name ?? 'No router' }}</div></div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>Host</th><th>Path</th><th>Server</th><th>Comment</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td><span class="mono">{{ $row['dst-host'] ?? '—' }}</span></td>
                        <td>{{ $row['path'] ?? '—' }}</td>
                        <td>{{ $row['server'] ?? 'all' }}</td>
                        <td>{{ $row['comment'] ?? '—' }}</td>
                        <td>@if (($row['disabled'] ?? 'false') === 'true')<span class="badge badge-yellow">Disabled</span>@else<span class="badge badge-green">Enabled</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:24px;">No walled-garden entries.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
