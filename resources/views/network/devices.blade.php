@extends('layouts.app')

@section('title', 'MikroTik Devices')
@section('breadcrumb', 'MikroTik Devices')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">MikroTik Devices</div>
        <div class="page-subtitle">Manage and monitor all network infrastructure.</div>
    </div>
    @if (auth()->user()->isAdmin())
        <div class="page-actions">
            <button type="button" class="btn btn-primary btn-sm" onclick="openModal('addRouterModal')"><i class="fas fa-plus"></i> Add Router</button>
        </div>
    @endif
</div>

@if ($errors->has('router'))
    <div class="auth-alert auth-alert-error" style="margin-bottom:16px;">{{ $errors->first('router') }}</div>
@endif

<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue"><i class="fas fa-router"></i></div>
        <div class="stat-label">Total Devices</div>
        <div class="stat-value">{{ $stats['total'] }}</div>
        <div class="stat-change">Registered</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-circle-check"></i></div>
        <div class="stat-label">Online</div>
        <div class="stat-value">{{ $stats['online'] }}</div>
        <div class="stat-change">Reachable via API</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-icon yellow"><i class="fas fa-triangle-exclamation"></i></div>
        <div class="stat-label">Offline</div>
        <div class="stat-value">{{ $stats['offline'] }}</div>
        <div class="stat-change">Unreachable</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon purple"><i class="fas fa-circle-question"></i></div>
        <div class="stat-label">Unknown</div>
        <div class="stat-value">{{ $stats['unknown'] }}</div>
        <div class="stat-change">Not yet synced</div>
    </div>
</div>

<div class="device-grid">
    @forelse ($routers as $router)
        <div class="device-card">
            <div class="device-header">
                <div>
                    <div class="device-name">
                        <span class="device-status-dot {{ $router->status === 'online' ? 'online' : ($router->status === 'offline' ? 'warning' : '') }}"></span>
                        {{ $router->name }}
                    </div>
                    <div class="device-ip">{{ $router->ip_address }}:{{ $router->api_port }}</div>
                </div>
                <span class="badge {{ $router->status === 'online' ? 'badge-green' : ($router->status === 'offline' ? 'badge-yellow' : 'badge-gray') }}">{{ ucfirst($router->status) }}</span>
            </div>
            <div class="device-metrics">
                <div class="device-metric-item">
                    <div class="device-metric-label">CPU</div>
                    <div class="device-metric-val">{{ $router->cpu_usage !== null ? $router->cpu_usage.'%' : '—' }}</div>
                </div>
                <div class="device-metric-item">
                    <div class="device-metric-label">Memory</div>
                    <div class="device-metric-val">{{ $router->memory_usage !== null ? $router->memory_usage.'%' : '—' }}</div>
                </div>
                <div class="device-metric-item">
                    <div class="device-metric-label">Version</div>
                    <div class="device-metric-val" style="font-size:13px;">{{ $router->version ?? '—' }}</div>
                </div>
                <div class="device-metric-item">
                    <div class="device-metric-label">Branch</div>
                    <div class="device-metric-val" style="font-size:13px;">{{ $router->branch?->name ?? '—' }}</div>
                </div>
            </div>
            <div class="device-actions">
                <form method="POST" action="{{ route('network.devices.sync', $router) }}" style="flex:1;">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm w-full"><i class="fas fa-sync"></i> Sync Now</button>
                </form>
                @if (auth()->user()->isAdmin())
                    <form method="POST" action="{{ route('network.devices.destroy', $router) }}" onsubmit="return confirm('Remove {{ $router->name }}?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div class="card" style="grid-column:1/-1;text-align:center;color:var(--text-muted);">
            No routers registered yet. Add your first MikroTik device to start syncing network data.
        </div>
    @endforelse
</div>

<div class="modal-overlay" id="addRouterModal">
    <div class="modal">
        <form method="POST" action="{{ route('network.devices.store') }}">
            @csrf
            <div class="modal-header"><div class="modal-title">Add MikroTik Router</div><button type="button" class="modal-close" onclick="closeModal('addRouterModal')"><i class="fas fa-times"></i></button></div>
            <div class="modal-body">
                <div class="mb-12"><label class="form-label">Name</label><input class="form-control" type="text" name="name" placeholder="e.g. Main Gateway" required></div>
                <div class="mb-12"><label class="form-label">IP Address</label><input class="form-control" type="text" name="ip_address" placeholder="192.168.88.1" required></div>
                <div class="mb-12"><label class="form-label">API Port</label><input class="form-control" type="number" name="api_port" value="8728" min="1" max="65535"></div>
                <div class="mb-12"><label class="form-label">Username</label><input class="form-control" type="text" name="username" placeholder="admin" required></div>
                <div class="mb-12"><label class="form-label">Password</label><input class="form-control" type="password" name="password" required></div>
                <div class="mb-12"><label class="form-label">Branch</label>
                    <select class="form-control" name="branch_id">
                        <option value="">No branch</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="auth-checkbox">
                    <input type="checkbox" name="api_ssl" value="1">
                    <span>Use SSL (API-SSL, port 8729)</span>
                </label>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" onclick="closeModal('addRouterModal')">Cancel</button><button type="submit" class="btn btn-primary">Add Router</button></div>
        </form>
    </div>
</div>
@endsection
