@extends('layouts.app')

@section('title', 'Interfaces')
@section('breadcrumb', 'Interfaces')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Interfaces</div>
        <div class="page-subtitle">Live interface status from {{ $router?->name ?? 'the router' }}.</div>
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
        <div class="stat-icon blue"><i class="fas fa-network-wired"></i></div>
        <div class="stat-label">Interfaces</div>
        <div class="stat-value">{{ count($rows) }}</div>
        <div class="stat-change">Live total</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-circle-check"></i></div>
        <div class="stat-label">Running</div>
        <div class="stat-value">{{ collect($rows)->where('running', 'true')->count() }}</div>
        <div class="stat-change">Operational</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-icon yellow"><i class="fas fa-circle-xmark"></i></div>
        <div class="stat-label">Disabled</div>
        <div class="stat-value">{{ collect($rows)->where('disabled', 'true')->count() }}</div>
        <div class="stat-change">Not in service</div>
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
            <thead><tr><th>Name</th><th>Type</th><th>MTU</th><th>L2 MTU</th><th>MAC</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $row['name'] ?? '' }}</td>
                        <td>{{ $row['type'] ?? '' }}</td>
                        <td>{{ $row['mtu'] ?? '—' }}</td>
                        <td>{{ $row['l2mtu'] ?? '—' }}</td>
                        <td><span class="mono">{{ $row['mac-address'] ?? '—' }}</span></td>
                        <td>
                            @if (($row['disabled'] ?? 'false') === 'true')
                                <span class="badge badge-yellow">Disabled</span>
                            @elseif (($row['running'] ?? 'false') === 'true')
                                <span class="badge badge-green">Running</span>
                            @else
                                <span class="badge badge-red">Down</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">No interface data available.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
