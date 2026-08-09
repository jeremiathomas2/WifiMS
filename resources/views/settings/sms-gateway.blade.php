@extends('layouts.app')

@section('title', 'SMS Gateway')
@section('breadcrumb', 'SMS Gateway')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">SMS Gateway</div>
        <div class="page-subtitle">Configure provider credentials and delivery behavior.</div>
    </div>
</div>

<form method="POST" action="{{ route('settings.sms-gateway.store') }}" class="card" style="max-width:640px;">
    @csrf
    <div class="card-header">
        <div>
            <div class="card-title">Provider</div>
            <div class="card-subtitle">Choose the active SMS driver. 'Log' writes messages to the log for development.</div>
        </div>
    </div>
    <div class="mb-12"><label class="form-label">Driver</label>
        <select class="form-control" name="settings[sms.provider]">
            <option value="log" @selected(\App\Models\Setting::get('sms.provider', 'log') === 'log')>Log (development)</option>
            <option value="africastalking" @selected(\App\Models\Setting::get('sms.provider') === 'africastalking')>Africa's Talking</option>
            <option value="beem" @selected(\App\Models\Setting::get('sms.provider') === 'beem')>Beem Africa</option>
            <option value="none" @selected(\App\Models\Setting::get('sms.provider') === 'none')>Disabled</option>
        </select>
    </div>
    <div class="mb-12"><label class="form-label">Username</label><input class="form-control" type="text" name="settings[sms.username]" value="{{ \App\Models\Setting::get('sms.username', 'onlink') }}" placeholder="Africa's Talking username"></div>
    <div class="mb-12"><label class="form-label">API Key</label><input class="form-control" type="text" name="settings[sms.api_key]" value="{{ \App\Models\Setting::get('sms.api_key') }}"></div>
    <div class="mb-12"><label class="form-label">API Secret</label><input class="form-control" type="text" name="settings[sms.api_secret]" value="{{ \App\Models\Setting::get('sms.api_secret') }}" placeholder="Beem secret key"></div>
    <div class="mb-12"><label class="form-label">Sender ID</label><input class="form-control" type="text" name="settings[sms.sender_id]" value="{{ \App\Models\Setting::get('sms.sender_id', 'ONLINK') }}"></div>
    <div class="mb-12"><label class="form-label">Expiry Reminder Hours Before</label><input class="form-control" type="number" name="settings[sms.remind_hours_before]" value="{{ \App\Models\Setting::get('sms.remind_hours_before', 24) }}"></div>
    <button type="submit" class="btn btn-primary">Save Settings</button>
</form>
@endsection
