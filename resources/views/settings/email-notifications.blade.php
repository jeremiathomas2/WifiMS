@extends('layouts.app')

@section('title', 'Email Notifications')
@section('breadcrumb', 'Email Notifications')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Email Notifications</div>
        <div class="page-subtitle">Set templates, sender identity, and triggers.</div>
    </div>
</div>

<form method="POST" action="{{ route('settings.email-notifications.store') }}" class="card" style="max-width:640px;">
    @csrf
    <div class="card-header">
        <div>
            <div class="card-title">Sender</div>
        </div>
    </div>
    <div class="mb-12"><label class="form-label">From Address</label><input class="form-control" type="email" name="settings[email.from_address]" value="{{ \App\Models\Setting::get('email.from_address', 'no-reply@onlink.test') }}"></div>
    <div class="mb-12"><label class="form-label">From Name</label><input class="form-control" type="text" name="settings[email.from_name]" value="{{ \App\Models\Setting::get('email.from_name', 'OnLink Net') }}"></div>
    <div class="mb-12">
        <label class="auth-checkbox">
            <input type="checkbox" name="settings[email.receipts_enabled]" value="1" @checked(\App\Models\Setting::get('email.receipts_enabled') == 1)>
            <span>Send payment receipts by email</span>
        </label>
    </div>
    <div class="mb-12">
        <label class="auth-checkbox">
            <input type="checkbox" name="settings[email.expiry_reminders_enabled]" value="1" @checked(\App\Models\Setting::get('email.expiry_reminders_enabled') == 1)>
            <span>Send expiry reminders by email</span>
        </label>
    </div>
    <button type="submit" class="btn btn-primary">Save Settings</button>
</form>
@endsection
