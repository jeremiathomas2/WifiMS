@extends('layouts.app')

@section('title', 'Access Points')
@section('breadcrumb', 'Access Points')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Access Points</div>
        <div class="page-subtitle">Wireless inventory synced from your routers.</div>
    </div>
    <div class="page-actions">
        <a href="{{ route('network.devices') }}" class="btn btn-secondary btn-sm"><i class="fas fa-ethernet"></i> Routers</a>
        <button type="button" class="btn btn-secondary btn-sm" onclick="location.reload()"><i class="fas fa-rotate"></i> Refresh</button>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue"><i class="fas fa-wifi"></i></div>
        <div class="stat-label">Access Points</div>
        <div class="stat-value">{{ number_format($stats['total']) }}</div>
        <div class="stat-change">Synced inventory</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-circle-check"></i></div>
        <div class="stat-label">Online</div>
        <div class="stat-value">{{ number_format($stats['online']) }}</div>
        <div class="stat-change">Reporting now</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-icon yellow"><i class="fas fa-triangle-exclamation"></i></div>
        <div class="stat-label">Offline</div>
        <div class="stat-value">{{ number_format($stats['offline']) }}</div>
        <div class="stat-change">Needs attention</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon purple"><i class="fas fa-users"></i></div>
        <div class="stat-label">Connected Clients</div>
        <div class="stat-value">{{ number_format($stats['clients']) }}</div>
        <div class="stat-change">Across all access points</div>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead>
                <tr>
                    <th>Access Point</th>
                    <th>Router</th>
                    <th>Branch</th>
                    <th>MAC Address</th>
                    <th>Model</th>
                    <th>Channel</th>
                    <th>Clients</th>
                    <th>Last Seen</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($accessPoints as $accessPoint)
                    <tr>
                        <td>
                            <div style="font-weight:600;">{{ $accessPoint->name }}</div>
                            @if ($accessPoint->firmware)
                                <div class="card-subtitle">Firmware {{ $accessPoint->firmware }}</div>
                            @endif
                        </td>
                        <td>{{ $accessPoint->router?->name ?? '—' }}</td>
                        <td>{{ $accessPoint->router?->branch?->name ?? '—' }}</td>
                        <td><span class="mono">{{ $accessPoint->mac ?? '—' }}</span></td>
                        <td>{{ $accessPoint->model ?? '—' }}</td>
                        <td>{{ $accessPoint->channel ?? '—' }}</td>
                        <td>{{ number_format((int) $accessPoint->clients_count) }}</td>
                        <td>{{ $accessPoint->last_seen_at?->diffForHumans() ?? 'Never' }}</td>
                        <td>
                            @if ($accessPoint->status === 'online')
                                <span class="badge badge-green">Online</span>
                            @elseif ($accessPoint->status === 'offline')
                                <span class="badge badge-red">Offline</span>
                            @else
                                <span class="badge badge-yellow">{{ ucfirst($accessPoint->status) }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align:center;color:var(--text-muted);padding:24px;">
                            No access points have been synced yet. Add a router and run a sync to populate inventory.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
