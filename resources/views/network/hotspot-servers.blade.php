@extends('layouts.app')

@section('title', 'Hotspot Servers')
@section('breadcrumb', 'Hotspot Servers')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Hotspot Servers</div>
        <div class="page-subtitle">Live active hotspot sessions from {{ $router?->name ?? 'the router' }}.</div>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-secondary btn-sm" onclick="location.reload()"><i class="fas fa-rotate"></i> Refresh</button>
    </div>
</div>

@if ($error)
    <div class="alert alert-warning"><i class="fas fa-triangle-exclamation"></i> {{ $error }}</div>
@endif

<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue"><i class="fas fa-user-clock"></i></div>
        <div class="stat-label">Active Sessions</div>
        <div class="stat-value">{{ count($rows) }}</div>
        <div class="stat-change">Live total</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-user-check"></i></div>
        <div class="stat-label">Authorized</div>
        <div class="stat-value">{{ collect($rows)->where('authorized', 'true')->count() }}</div>
        <div class="stat-change">Connected users</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-icon yellow"><i class="fas fa-hourglass-half"></i></div>
        <div class="stat-label">Idle Timeout</div>
        <div class="stat-value">{{ collect($rows)->max('idle-time') ?? 0 }}s</div>
        <div class="stat-change">Longest idle</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon purple"><i class="fas fa-rotate"></i></div>
        <div class="stat-label">Last Sync</div>
        <div class="stat-value">{{ $synced_at ? $synced_at->format('H:i:s') : '—' }}</div>
        <div class="stat-change">{{ $router?->name }}</div>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>User</th><th>IP Address</th><th>MAC</th><th>Uptime</th><th>Bytes In/Out</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $row['user'] ?? '' }}</td>
                        <td><span class="mono">{{ $row['address'] ?? '' }}</span></td>
                        <td><span class="mono">{{ $row['mac-address'] ?? '—' }}</span></td>
                        <td>{{ $row['uptime'] ?? '—' }}</td>
                        <td>{{ $row['bytes-in'] ?? '0' }} / {{ $row['bytes-out'] ?? '0' }}</td>
                        <td>
                            @if (($row['authorized'] ?? 'false') === 'true')
                                <span class="badge badge-green">Authorized</span>
                            @elseif (($row['authenticated'] ?? 'false') === 'true')
                                <span class="badge badge-blue">Authenticated</span>
                            @else
                                <span class="badge badge-yellow">Guest</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">No active hotspot sessions.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
