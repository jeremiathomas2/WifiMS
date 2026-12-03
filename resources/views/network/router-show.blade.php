@extends('layouts.app')

@section('title', $router->name)
@section('breadcrumb', 'Network Devices')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">{{ $router->name }}</div>
        <div class="page-subtitle">
            {{ $router->vendor_label }}
            <span class="badge {{ $router->status === 'online' ? 'badge-green' : ($router->status === 'offline' ? 'badge-yellow' : 'badge-gray') }}" style="margin-left:8px;">
                {{ ucfirst($router->status) }}
            </span>
            @if ($router->last_synced_at)
                <span class="text-muted" style="font-size:12px;">Synced {{ $router->last_synced_at->diffForHumans() }}</span>
            @endif
        </div>
    </div>
    <div class="page-actions">
        @if (auth()->user()->isAdmin())
            <a href="{{ route('network.devices.edit', $router) }}" class="btn btn-secondary btn-sm"><i class="fas fa-pen"></i> Edit</a>
        @endif
        <form method="POST" action="{{ route('network.devices.sync', $router) }}" style="display:inline;">
            @csrf
            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-sync"></i> Sync Now</button>
        </form>
    </div>
</div>

@if (session('status'))
    <div class="auth-alert auth-alert-success" style="margin-bottom:16px;">{{ session('status') }}</div>
@endif

@error('router')
    <div class="auth-alert auth-alert-error" style="margin-bottom:16px;">{{ $message }}</div>
@enderror

<div class="router-meta card" style="margin-bottom:20px;">
    <div class="device-metrics">
        <div class="device-metric-item"><div class="device-metric-label">Endpoint</div><div class="device-metric-val">{{ $router->ip_address ? $router->ip_address.':'.$router->api_port : ($router->base_url ?? '—') }}</div></div>
        <div class="device-metric-item"><div class="device-metric-label">Model</div><div class="device-metric-val">{{ $router->model_name ?? '—' }}</div></div>
        <div class="device-metric-item"><div class="device-metric-label">Version</div><div class="device-metric-val">{{ $router->version ?? '—' }}</div></div>
        <div class="device-metric-item"><div class="device-metric-label">Serial</div><div class="device-metric-val">{{ $router->serial_number ?? '—' }}</div></div>
        <div class="device-metric-item"><div class="device-metric-label">CPU</div><div class="device-metric-val">{{ $router->cpu_usage !== null ? $router->cpu_usage.'%' : '—' }}</div></div>
        <div class="device-metric-item"><div class="device-metric-label">Memory</div><div class="device-metric-val">{{ $router->memory_usage !== null ? $router->memory_usage.'%' : '—' }}</div></div>
        <div class="device-metric-item"><div class="device-metric-label">Branch</div><div class="device-metric-val">{{ $router->branch?->name ?? '—' }}</div></div>
    </div>
</div>

@if ($error)
    <div class="card" style="padding:24px;text-align:center;color:var(--danger,#dc3545);">
        <i class="fas fa-triangle-exclamation" style="font-size:28px;margin-bottom:8px;"></i>
        <div style="font-weight:600;">{{ $error }}</div>
        <div class="text-muted" style="font-size:13px;margin-top:6px;">Try the Sync button once the device is reachable and its credentials are correct.</div>
    </div>
@else
    <div class="tab-nav" style="display:flex;gap:4px;border-bottom:1px solid var(--border,#e5e7eb);margin-bottom:18px;">
        <span class="tab-btn tab-btn-active" data-tab="overview">Overview</span>
        <span class="tab-btn" data-tab="aps">Access Points <span class="badge badge-gray">{{ count($session['aps']) }}</span></span>
        <span class="tab-btn" data-tab="sessions">Live Sessions <span class="badge badge-gray">{{ count($session['sessions']) }}</span></span>
        @if ($session['management'])
            <span class="tab-btn" data-tab="users">Hotspot Users <span class="badge badge-gray">{{ count($session['users']) }}</span></span>
        @endif
    </div>

    <div id="tab-overview">
        <div class="stats-grid">
            <div class="stat-card blue"><div class="stat-icon blue"><i class="fas fa-wifi"></i></div><div class="stat-label">Access Points</div><div class="stat-value">{{ $session['info']['ap_count'] ?? count($session['aps']) }}</div></div>
            <div class="stat-card green"><div class="stat-icon green"><i class="fas fa-users"></i></div><div class="stat-label">Active Clients</div><div class="stat-value">{{ $session['info']['client_count'] ?? count($session['sessions']) }}</div></div>
            <div class="stat-card purple"><div class="stat-icon purple"><i class="fas fa-circle-info"></i></div><div class="stat-label">Management</div><div class="stat-value">{{ $session['management'] ? 'Full' : 'Monitor' }}</div></div>
            <div class="stat-card yellow"><div class="stat-icon yellow"><i class="fas fa-clock"></i></div><div class="stat-label">Controller</div><div class="stat-value" style="font-size:20px;">{{ $session['info']['version'] ?? '—' }}</div></div>
        </div>

        <div class="card" style="padding:20px;margin-top:20px;">
            <h3 style="margin:0 0 14px;font-size:15px;">Device Info</h3>
            <table class="table">
                <tbody>
                    @foreach ($session['info'] as $key => $value)
                        <tr>
                            <td style="width:180px;color:var(--text-muted);">{{ Str::headline(str_replace('_', ' ', $key)) }}</td>
                            <td>{{ $value !== null && $value !== '' ? $value : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div id="tab-aps" style="display:none;">
        <div class="card" style="padding:0;overflow:hidden;">
            <table class="table">
                <thead>
                    <tr><th>Name</th><th>MAC</th><th>Model</th><th>Channel</th><th>Clients</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse ($session['aps'] as $ap)
                        <tr>
                            <td>{{ $ap['name'] ?? '—' }}</td>
                            <td>{{ $ap['mac'] ?? '—' }}</td>
                            <td>{{ $ap['model'] ?? '—' }}</td>
                            <td>{{ $ap['channel'] ?? '—' }}</td>
                            <td>{{ $ap['clients_count'] ?? 0 }}</td>
                            <td><span class="badge {{ ($ap['status'] ?? '') === 'online' ? 'badge-green' : 'badge-yellow' }}">{{ ucfirst($ap['status'] ?? 'unknown') }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">No access points reported.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div id="tab-sessions" style="display:none;">
        <div class="card" style="padding:0;overflow:hidden;">
            <table class="table">
                <thead>
                    <tr><th>User / Device</th><th>IP</th><th>MAC</th><th>AP</th><th>Down</th><th>Up</th><th>Uptime</th></tr>
                </thead>
                <tbody>
                    @forelse ($session['sessions'] as $s)
                        <tr>
                            <td>{{ $s['user'] ?? '—' }}</td>
                            <td>{{ $s['address'] ?? '—' }}</td>
                            <td>{{ $s['mac'] ?? '—' }}</td>
                            <td>{{ $s['ap_name'] ?? '—' }}</td>
                            <td>{{ $s['speed_mbps_down'] !== null ? number_format($s['speed_mbps_down'], 2).' Mbps' : '—' }}</td>
                            <td>{{ $s['speed_mbps_up'] !== null ? number_format($s['speed_mbps_up'], 2).' Mbps' : '—' }}</td>
                            <td>{{ $s['uptime'] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:24px;">No live sessions.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($session['management'])
        <div id="tab-users" style="display:none;">
            <div class="card" style="padding:0;overflow:hidden;">
                <table class="table">
                    <thead>
                        <tr><th>Name</th><th>Profile</th><th>Limit Total</th><th>Limit Uptime</th><th>Disabled</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($session['users'] as $u)
                            <tr>
                                <td>{{ $u['name'] ?? '—' }}</td>
                                <td>{{ $u['profile'] ?? '—' }}</td>
                                <td>{{ isset($u['limit-bytes-total']) ? number_format((float) $u['limit-bytes-total']) : '—' }}</td>
                                <td>{{ $u['limit-uptime'] ?? '—' }}</td>
                                <td>{{ ($u['disabled'] ?? '') === 'true' ? 'Yes' : 'No' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:24px;">No hotspot users.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endif
@endsection

@push('scripts')
<script>
(function () {
function init() {
    var tabs = document.querySelectorAll('.tab-btn');
    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            tabs.forEach(function (t) { t.classList.remove('tab-btn-active'); });
            document.querySelectorAll('[id^="tab-"]').forEach(function (p) { p.style.display = 'none'; });
            tab.classList.add('tab-btn-active');
            var panel = document.querySelector('#tab-' + tab.getAttribute('data-tab'));
            if (panel) panel.style.display = '';
        });
    });
}
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
}());
</script>
@endpush
