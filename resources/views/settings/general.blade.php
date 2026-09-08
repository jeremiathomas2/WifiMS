@extends('layouts.app')

@section('title', 'General Settings')
@section('breadcrumb', 'General')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">General Settings</div>
        <div class="page-subtitle">Control company profile, timezone, and defaults.</div>
    </div>
</div>

<form method="POST" action="{{ route('settings.general.store') }}" class="card" style="max-width:640px;">
    @csrf
    <div class="card-header">
        <div>
            <div class="card-title">Company Profile</div>
        </div>
    </div>
    <div class="mb-12"><label class="form-label">Company Name</label><input class="form-control" type="text" name="settings[company.name]" value="{{ \App\Models\Setting::get('company.name', 'OnLink Net') }}"></div>
    <div class="mb-12"><label class="form-label">City</label><input class="form-control" type="text" name="settings[company.city]" value="{{ \App\Models\Setting::get('company.city', 'Mwanza, Tanzania') }}"></div>
    <div class="mb-12"><label class="form-label">Currency</label>
        <select class="form-control" name="settings[payment.currency]">
            <option value="TZS" @selected(\App\Models\Setting::get('payment.currency', 'TZS') === 'TZS')>TZS</option>
            <option value="KES" @selected(\App\Models\Setting::get('payment.currency', 'TZS') === 'KES')>KES</option>
            <option value="USD" @selected(\App\Models\Setting::get('payment.currency', 'TZS') === 'USD')>USD</option>
        </select>
    </div>
    <div class="mb-12"><label class="form-label">Timezone</label>
        <select class="form-control" name="settings[app.timezone]">
            @foreach (timezone_identifiers_list() as $tz)
                <option value="{{ $tz }}" @selected(config('app.timezone') === $tz)>{{ $tz }}</option>
            @endforeach
        </select>
    </div>
    <div class="mb-12">
        <input type="hidden" name="settings[auth.registration_enabled]" value="0">
        <label class="form-label" style="display:flex;align-items:center;gap:8px;">
            <input type="checkbox" name="settings[auth.registration_enabled]" value="1" @checked(\App\Models\Setting::get('auth.registration_enabled', 0) === '1')>
            Allow self-registration of operator accounts
        </label>
    </div>
    <button type="submit" class="btn btn-primary">Save Settings</button>
</form>
@endsection
