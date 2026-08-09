@extends('layouts.app')

@section('title', 'Signal Monitor')
@section('breadcrumb', 'Signal Monitor')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Signal Monitor</div>
        <div class="page-subtitle">Live wireless registrations from {{ $router?->name ?? 'the router' }}.</div>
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
        <div class="stat-icon blue"><i class="fas fa-tower-broadcast"></i></div>
        <div class="stat-label">Registrations</div>
        <div class="stat-value">{{ count($rows) }}</div>
        <div class="stat-change">Live total</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-signal"></i></div>
        <div class="stat-label">Best RSSI</div>
        <div class="stat-value">{{ collect($rows)->filter(fn ($r) => isset($r['signal-strength']) && is_numeric($r['signal-strength']))->max('signal-strength') ?? '—' }}</div>
        <div class="stat-change">dBm</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-icon yellow"><i class="fas fa-gauge-high"></i></div>
        <div class="stat-label">Worst Signal</div>
        <div class="stat-value">{{ collect($rows)->filter(fn ($r) => isset($r['signal-strength']) && is_numeric($r['signal-strength']))->min('signal-strength') ?? '—' }}</div>
        <div class="stat-change">dBm</div>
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
            <thead><tr><th>Interface</th><th>MAC</th><th>Signal</th><th>Noise</th><th>SNR</th><th>Rate</th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $row['interface'] ?? '' }}</td>
                        <td><span class="mono">{{ $row['mac-address'] ?? '—' }}</span></td>
                        <td>{{ $row['signal-strength'] ?? '—' }}</td>
                        <td>{{ $row['signal-to-noise'] ?? $row['noise-floor'] ?? '—' }}</td>
                        <td>{{ $row['signal-to-noise'] ?? '—' }}</td>
                        <td>{{ $row['rate'] ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">No wireless registrations available.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
