@extends('layouts.app')

@section('title', 'Bandwidth Queues')
@section('breadcrumb', 'Bandwidth Queues')

@section('content')
@php
    $enabled = collect($rows)->where('disabled', '!=', 'true')->count();
    $limited = collect($rows)->filter(fn ($row) => ! empty($row['max-limit']))->count();
@endphp
<div class="page-header">
    <div>
        <div class="page-title">Bandwidth Queues</div>
        <div class="page-subtitle">Live simple queues from {{ $router?->name ?? 'the router' }}.</div>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-secondary btn-sm" onclick="location.reload()"><i class="fas fa-rotate"></i> Refresh</button>
    </div>
</div>

@if ($error)
    <div class="alert alert-warning"><i class="fas fa-triangle-exclamation"></i> {{ $error }}</div>
@endif

<div class="stats-grid">
    <div class="stat-card blue"><div class="stat-icon blue"><i class="fas fa-gauge-high"></i></div><div class="stat-label">Queues</div><div class="stat-value">{{ count($rows) }}</div><div class="stat-change">Live total</div></div>
    <div class="stat-card green"><div class="stat-icon green"><i class="fas fa-circle-check"></i></div><div class="stat-label">Enabled</div><div class="stat-value">{{ $enabled }}</div><div class="stat-change">Active shaping</div></div>
    <div class="stat-card yellow"><div class="stat-icon yellow"><i class="fas fa-wave-square"></i></div><div class="stat-label">Rate Limited</div><div class="stat-value">{{ $limited }}</div><div class="stat-change">With max-limit</div></div>
    <div class="stat-card purple"><div class="stat-icon purple"><i class="fas fa-rotate"></i></div><div class="stat-label">Last Sync</div><div class="stat-value">{{ $synced_at ? $synced_at->format('H:i:s') : '—' }}</div><div class="stat-change">{{ $router?->name ?? 'No router' }}</div></div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>Queue</th><th>Target</th><th>Max Limit</th><th>Burst Limit</th><th>Comment</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $row['name'] ?? '—' }}</td>
                        <td><span class="mono">{{ $row['target'] ?? '—' }}</span></td>
                        <td><span class="mono">{{ $row['max-limit'] ?? 'unlimited' }}</span></td>
                        <td><span class="mono">{{ $row['burst-limit'] ?? '—' }}</span></td>
                        <td>{{ $row['comment'] ?? '—' }}</td>
                        <td>@if (($row['disabled'] ?? 'false') === 'true')<span class="badge badge-yellow">Disabled</span>@else<span class="badge badge-green">Enabled</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">No simple queues available.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
