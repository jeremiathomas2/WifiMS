@extends('layouts.app')

@section('title', 'PPPoE')
@section('breadcrumb', 'PPPoE')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">PPPoE</div>
        <div class="page-subtitle">Live PPP sessions from {{ $router?->name ?? 'the router' }}.</div>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-secondary btn-sm" onclick="location.reload()"><i class="fas fa-rotate"></i> Refresh</button>
    </div>
</div>

@if ($error)
    <div class="alert alert-warning"><i class="fas fa-triangle-exclamation"></i> {{ $error }}</div>
@endif

<div class="stats-grid">
    <div class="stat-card blue"><div class="stat-icon blue"><i class="fas fa-plug"></i></div><div class="stat-label">Sessions</div><div class="stat-value">{{ count($rows) }}</div><div class="stat-change">Live total</div></div>
    <div class="stat-card green"><div class="stat-icon green"><i class="fas fa-network-wired"></i></div><div class="stat-label">Connected</div><div class="stat-value">{{ collect($rows)->filter(fn ($row) => ! empty($row['address']))->count() }}</div><div class="stat-change">With assigned address</div></div>
    <div class="stat-card yellow"><div class="stat-icon yellow"><i class="fas fa-clock"></i></div><div class="stat-label">Longest Uptime</div><div class="stat-value">{{ collect($rows)->pluck('uptime')->filter()->first() ?? '—' }}</div><div class="stat-change">Current sessions</div></div>
    <div class="stat-card purple"><div class="stat-icon purple"><i class="fas fa-rotate"></i></div><div class="stat-label">Last Sync</div><div class="stat-value">{{ $synced_at ? $synced_at->format('H:i:s') : '—' }}</div><div class="stat-change">{{ $router?->name ?? 'No router' }}</div></div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>User</th><th>Service</th><th>Address</th><th>Caller ID</th><th>Uptime</th><th>Encoding</th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $row['name'] ?? '—' }}</td>
                        <td><span class="badge badge-blue">{{ $row['service'] ?? 'pppoe' }}</span></td>
                        <td><span class="mono">{{ $row['address'] ?? '—' }}</span></td>
                        <td><span class="mono">{{ $row['caller-id'] ?? '—' }}</span></td>
                        <td>{{ $row['uptime'] ?? '—' }}</td>
                        <td>{{ $row['encoding'] ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">No active PPP sessions.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
