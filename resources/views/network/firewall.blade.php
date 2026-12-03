@extends('layouts.app')

@section('title', 'Firewall Rules')
@section('breadcrumb', 'Firewall Rules')

@section('content')
@php
    $enabled = collect($rows)->where('disabled', '!=', 'true')->count();
    $blocking = collect($rows)->filter(fn ($row) => in_array(strtolower($row['action'] ?? ''), ['drop', 'reject', 'tarpit'], true))->count();
@endphp
<div class="page-header">
    <div>
        <div class="page-title">Firewall Rules</div>
        <div class="page-subtitle">Live filter rules from {{ $router?->name ?? 'the router' }}.</div>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-secondary btn-sm" onclick="location.reload()"><i class="fas fa-rotate"></i> Refresh</button>
    </div>
</div>

@if ($error)
    <div class="alert alert-warning"><i class="fas fa-triangle-exclamation"></i> {{ $error }}</div>
@endif

<div class="stats-grid">
    <div class="stat-card blue"><div class="stat-icon blue"><i class="fas fa-shield-halved"></i></div><div class="stat-label">Filter Rules</div><div class="stat-value">{{ count($rows) }}</div><div class="stat-change">Live total</div></div>
    <div class="stat-card green"><div class="stat-icon green"><i class="fas fa-circle-check"></i></div><div class="stat-label">Enabled</div><div class="stat-value">{{ $enabled }}</div><div class="stat-change">Active rules</div></div>
    <div class="stat-card yellow"><div class="stat-icon yellow"><i class="fas fa-ban"></i></div><div class="stat-label">Blocking</div><div class="stat-value">{{ $blocking }}</div><div class="stat-change">Drop / reject rules</div></div>
    <div class="stat-card purple"><div class="stat-icon purple"><i class="fas fa-rotate"></i></div><div class="stat-label">Last Sync</div><div class="stat-value">{{ $synced_at ? $synced_at->format('H:i:s') : '—' }}</div><div class="stat-change">{{ $router?->name ?? 'No router' }}</div></div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>#</th><th>Chain</th><th>Action</th><th>Protocol</th><th>Source</th><th>Destination</th><th>Comment</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($rows as $index => $row)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $row['chain'] ?? '—' }}</td>
                        <td><span class="badge {{ in_array(strtolower($row['action'] ?? ''), ['drop', 'reject', 'tarpit'], true) ? 'badge-red' : 'badge-green' }}">{{ $row['action'] ?? '—' }}</span></td>
                        <td>{{ $row['protocol'] ?? 'any' }}</td>
                        <td><span class="mono">{{ $row['src-address'] ?? 'any' }}</span></td>
                        <td><span class="mono">{{ $row['dst-address'] ?? 'any' }}</span></td>
                        <td>{{ $row['comment'] ?? '—' }}</td>
                        <td>@if (($row['disabled'] ?? 'false') === 'true')<span class="badge badge-yellow">Disabled</span>@else<span class="badge badge-green">Enabled</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:24px;">No firewall filter rules available.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
