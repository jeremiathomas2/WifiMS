@extends('layouts.app')

@section('title', 'SSID Management')
@section('breadcrumb', 'SSID Management')

@section('content')
@php
    $enabled = collect($rows)->where('disabled', '!=', 'true')->count();
    $virtual = collect($rows)->filter(fn ($row) => ($row['master-interface'] ?? '') !== '')->count();
@endphp
<div class="page-header">
    <div>
        <div class="page-title">SSID Management</div>
        <div class="page-subtitle">Live wireless interfaces from {{ $router?->name ?? 'the router' }}.</div>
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
        <div class="stat-label">Wireless Interfaces</div>
        <div class="stat-value">{{ count($rows) }}</div>
        <div class="stat-change">Live total</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-circle-check"></i></div>
        <div class="stat-label">Enabled</div>
        <div class="stat-value">{{ $enabled }}</div>
        <div class="stat-change">Broadcasting</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-icon yellow"><i class="fas fa-layer-group"></i></div>
        <div class="stat-label">Virtual APs</div>
        <div class="stat-value">{{ $virtual }}</div>
        <div class="stat-change">Slaved interfaces</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon purple"><i class="fas fa-rotate"></i></div>
        <div class="stat-label">Last Sync</div>
        <div class="stat-value">{{ $synced_at ? $synced_at->format('H:i:s') : '—' }}</div>
        <div class="stat-change">{{ $router?->name ?? 'No router' }}</div>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead>
                <tr>
                    <th>Interface</th>
                    <th>SSID</th>
                    <th>Band</th>
                    <th>Frequency</th>
                    <th>Mode</th>
                    <th>Master Interface</th>
                    <th>Security</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $row['name'] ?? '—' }}</td>
                        <td><span class="badge badge-blue">{{ $row['ssid'] ?? '—' }}</span></td>
                        <td>{{ $row['band'] ?? '—' }}</td>
                        <td>{{ $row['frequency'] ?? '—' }}</td>
                        <td>{{ $row['mode'] ?? '—' }}</td>
                        <td>{{ $row['master-interface'] ?? '—' }}</td>
                        <td>{{ $row['security-profile'] ?? '—' }}</td>
                        <td>
                            @if (($row['disabled'] ?? 'false') === 'true')
                                <span class="badge badge-yellow">Disabled</span>
                            @else
                                <span class="badge badge-green">Enabled</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center;color:var(--text-muted);padding:24px;">
                            No wireless interfaces are available from the selected router.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
