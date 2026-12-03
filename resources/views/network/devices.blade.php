@extends('layouts.app')

@section('title', 'Network Devices')
@section('breadcrumb', 'Network Devices')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Network Devices</div>
        <div class="page-subtitle">Manage and monitor all network infrastructure (MikroTik, TP-Link, catalogue).</div>
    </div>
    @if (auth()->user()->isAdmin())
        <div class="page-actions">
            <button type="button" class="btn btn-primary btn-sm" onclick="openModal('addRouterModal')"><i class="fas fa-plus"></i> Add Device</button>
        </div>
    @endif
</div>

@if ($errors->has('router'))
    <div class="auth-alert auth-alert-error" style="margin-bottom:16px;">{{ $errors->first('router') }}</div>
@endif

<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue"><i class="fas fa-ethernet"></i></div>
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
                    <div class="device-ip">{{ $router->vendor_label }}</div>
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
                    <div class="device-metric-label">APs</div>
                    <div class="device-metric-val" style="font-size:13px;">{{ $router->accessPoints?->count() ?? 0 }}</div>
                </div>
            </div>
            <div class="device-actions">
                <a href="{{ route('network.devices.show', $router) }}" class="btn btn-secondary btn-sm" style="flex:1;text-align:center;"><i class="fas fa-eye"></i> Details</a>
                <form method="POST" action="{{ route('network.devices.sync', $router) }}" style="flex:1;">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm w-full"><i class="fas fa-sync"></i> Sync</button>
                </form>
                @if (auth()->user()->isAdmin())
                    <form method="POST" action="{{ route('network.devices.destroy', $router) }}" data-confirm="Remove {{ $router->name }}?" data-confirm-title="Remove device" data-confirm-ok="Remove" data-confirm-danger>
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div class="card" style="grid-column:1/-1;text-align:center;color:var(--text-muted);">
            No devices registered yet. Add your first device to start syncing network data.
        </div>
    @endforelse
</div>

<div class="modal-overlay" id="addRouterModal">
    <div class="modal">
        <form method="POST" action="{{ route('network.devices.store') }}">
            @csrf
            <div class="modal-header"><div class="modal-title">Add Network Device</div><button type="button" class="modal-close" onclick="closeModal('addRouterModal')"><i class="fas fa-times"></i></button></div>
            <div class="modal-body">
                <div class="mb-12">
                    <label class="form-label">Vendor / Type</label>
                    <select class="form-control" name="vendor" id="vendorSelect">
                        @foreach (\App\Models\Router::vendorOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="form-hint" id="vendorHint">MikroTik devices are fully managed (hotspot users, limits, sessions).</p>
                </div>
                <div class="mb-12"><label class="form-label">Name</label><input class="form-control" type="text" name="name" placeholder="e.g. Main Gateway" required></div>
                <div class="mb-12" id="ipField"><label class="form-label">IP Address</label><input class="form-control" type="text" name="ip_address" placeholder="192.168.88.1"></div>
                <div class="mb-12"><label class="form-label">API Port</label><input class="form-control" type="number" name="api_port" value="8728" min="1" max="65535"></div>
                <div class="mb-12" id="baseUrlField" style="display:none;"><label class="form-label">Controller / Base URL</label><input class="form-control" type="url" name="base_url" placeholder="https://omada.lan:8043"></div>
                <div class="mb-12" id="siteIdField" style="display:none;"><label class="form-label">Site ID (optional)</label><input class="form-control" type="text" name="site_id" placeholder="default"></div>
                <div class="mb-12"><label class="form-label">Username</label><input class="form-control" type="text" name="username" placeholder="admin" required></div>
                <div class="mb-12"><label class="form-label">Password</label><input class="form-control" type="password" name="password"></div>
                <div class="mb-12" id="modelField" style="display:none;"><label class="form-label">Model</label><input class="form-control" type="text" name="model_name" placeholder="e.g. RB2011UiAS"></div>
                <div class="mb-12" id="serialField" style="display:none;"><label class="form-label">Serial Number</label><input class="form-control" type="text" name="serial_number"></div>
                <div class="mb-12"><label class="form-label">Branch</label>
                    <select class="form-control" name="branch_id">
                        <option value="">No branch</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="auth-checkbox" id="sslField">
                    <input type="checkbox" name="api_ssl" value="1">
                    <span>Use SSL (API-SSL, port 8729)</span>
                </label>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" onclick="closeModal('addRouterModal')">Cancel</button><button type="submit" class="btn btn-primary">Add Device</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
function init() {
    var hints = {
        mikrotik: 'MikroTik devices are fully managed (hotspot users, limits, sessions).',
        tplink_omada: 'Omada controller: Full management (APs, clients, block/kick). Requires base URL + credentials.',
        tplink_cloud: 'TP-Link Cloud: monitoring only, no live per-client metrics.',
        unknown: 'Catalogue only: enter model/serial manually until the vendor is identified.',
    };
    function applyVendor(vendor) {
        var isMik = vendor === 'mikrotik';
        var isOmada = vendor === 'tplink_omada';
        var isUnknown = vendor === 'unknown';
        document.querySelector('#vendorHint').textContent = hints[vendor] || '';
        document.querySelector('#ipField').style.display = isMik ? '' : 'none';
        document.querySelector('#baseUrlField').style.display = isOmada ? '' : 'none';
        document.querySelector('#siteIdField').style.display = isOmada ? '' : 'none';
        document.querySelector('#modelField').style.display = (isMik || isUnknown) ? '' : 'none';
        document.querySelector('#serialField').style.display = isUnknown ? '' : 'none';
        document.querySelector('#sslField').style.display = isMik ? '' : 'none';
    }
    var sel = document.querySelector('#vendorSelect');
    if (sel) {
        sel.addEventListener('change', function () { applyVendor(sel.value); });
        applyVendor(sel.value);
    }
}
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
}());
</script>
@endpush
