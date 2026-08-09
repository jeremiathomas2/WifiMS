@extends('layouts.app')

@section('title', 'DHCP Server')
@section('breadcrumb', 'DHCP Server')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">DHCP Server</div>
        <div class="page-subtitle">Live DHCP leases from {{ $router?->name ?? 'the router' }}.</div>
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
        <div class="stat-icon blue"><i class="fas fa-ethernet"></i></div>
        <div class="stat-label">Leases</div>
        <div class="stat-value">{{ count($rows) }}</div>
        <div class="stat-change">Live total</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-circle-check"></i></div>
        <div class="stat-label">Bound</div>
        <div class="stat-value">{{ collect($rows)->where('status', 'bound')->count() }}</div>
        <div class="stat-change">Active leases</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-icon yellow"><i class="fas fa-hourglass-half"></i></div>
        <div class="stat-label">Offers</div>
        <div class="stat-value">{{ collect($rows)->where('status', 'offered')->count() }}</div>
        <div class="stat-change">Pending assignment</div>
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
            <thead><tr><th>Address</th><th>MAC</th><th>Host</th><th>Server</th><th>Expires After</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td><span class="mono">{{ $row['address'] ?? '' }}</span></td>
                        <td><span class="mono">{{ $row['mac-address'] ?? '—' }}</span></td>
                        <td>{{ $row['host-name'] ?? $row['comment'] ?? '—' }}</td>
                        <td>{{ $row['server'] ?? '—' }}</td>
                        <td>{{ isset($row['expires-after']) ? $row['expires-after'].'s' : '—' }}</td>
                        <td>
                            @if (($row['status'] ?? '') === 'bound')
                                <span class="badge badge-green">Bound</span>
                            @elseif (($row['status'] ?? '') === 'offered')
                                <span class="badge badge-yellow">Offered</span>
                            @elseif (($row['status'] ?? '') === 'waiting')
                                <span class="badge badge-blue">Waiting</span>
                            @else
                                <span class="badge badge-muted">{{ $row['status'] ?? '—' }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">No DHCP lease data available.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
