@extends('layouts.app')

@section('title', 'Edit '.$router->name)
@section('breadcrumb', 'Network Devices')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Edit {{ $router->name }}</div>
        <div class="page-subtitle">{{ $router->vendor_label }}</div>
    </div>
    <div class="page-actions">
        <a href="{{ route('network.devices.show', $router) }}" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back to Device</a>
        <a href="{{ route('network.devices') }}" class="btn btn-secondary btn-sm">All Devices</a>
    </div>
</div>

@if ($errors->any())
    <div class="auth-alert auth-alert-error" style="margin-bottom:16px;">
        <ul style="margin:0;padding-left:18px;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card" style="max-width:640px;padding:24px;">
    <form method="POST" action="{{ route('network.devices.update', $router) }}">
        @csrf
        @method('PUT')
        <div class="mb-12">
            <label class="form-label">Vendor / Type</label>
            <select class="form-control" name="vendor" id="vendorSelect">
                @foreach (\App\Models\Router::vendorOptions() as $value => $label)
                    <option value="{{ $value }}" @selected($router->vendor === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-12"><label class="form-label">Name</label><input class="form-control" type="text" name="name" value="{{ old('name', $router->name) }}" required></div>
        <div class="mb-12" id="ipField"><label class="form-label">IP Address</label><input class="form-control" type="text" name="ip_address" value="{{ old('ip_address', $router->ip_address) }}"></div>
        <div class="mb-12"><label class="form-label">API Port</label><input class="form-control" type="number" name="api_port" value="{{ old('api_port', $router->api_port) }}" min="1" max="65535"></div>
        <div class="mb-12" id="baseUrlField" style="display:none;"><label class="form-label">Controller / Base URL</label><input class="form-control" type="url" name="base_url" value="{{ old('base_url', $router->base_url) }}" placeholder="https://omada.lan:8043"></div>
        <div class="mb-12" id="siteIdField" style="display:none;"><label class="form-label">Site ID (optional)</label><input class="form-control" type="text" name="site_id" value="{{ old('site_id', $router->site_id) }}"></div>
        <div class="mb-12"><label class="form-label">Username</label><input class="form-control" type="text" name="username" value="{{ old('username', $router->username) }}" required></div>
        <div class="mb-12">
            <label class="form-label">Password <span class="text-muted">(leave blank to keep current)</span></label>
            <input class="form-control" type="password" name="password" autocomplete="new-password">
        </div>
        <div class="mb-12" id="modelField"><label class="form-label">Model</label><input class="form-control" type="text" name="model_name" value="{{ old('model_name', $router->model_name) }}"></div>
        <div class="mb-12" id="serialField" style="display:none;"><label class="form-label">Serial Number</label><input class="form-control" type="text" name="serial_number" value="{{ old('serial_number', $router->serial_number) }}"></div>
        <div class="mb-12">
            <label class="form-label">Branch</label>
            <select class="form-control" name="branch_id">
                <option value="">No branch</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected((int) $router->branch_id === (int) $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-12" id="sslField">
            <label class="auth-checkbox">
                <input type="checkbox" name="api_ssl" value="1" @checked($router->api_ssl)>
                <span>Use SSL (API-SSL, port 8729)</span>
            </label>
        </div>
        <div class="form-actions" style="display:flex;gap:8px;justify-content:flex-end;">
            <a href="{{ route('network.devices.show', $router) }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
function init() {
    function applyVendor(vendor) {
        var isMik = vendor === 'mikrotik';
        var isOmada = vendor === 'tplink_omada';
        var isUnknown = vendor === 'unknown';
        document.querySelector('#ipField').style.display = isMik ? '' : 'none';
        document.querySelector('#baseUrlField').style.display = isOmada ? '' : 'none';
        document.querySelector('#siteIdField').style.display = isOmada ? '' : 'none';
        document.querySelector('#modelField').style.display = isUnknown ? 'none' : '';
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
