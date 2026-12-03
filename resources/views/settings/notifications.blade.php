@extends('layouts.app')

@section('title', 'Notification Preferences')
@section('breadcrumb', 'Notification Preferences')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Notification Preferences</div>
        <div class="page-subtitle">Choose which system events appear in your in-app notification feed.</div>
    </div>
</div>

<form method="POST" action="{{ route('settings.notifications.update') }}" class="card" style="max-width:720px;">
    @csrf
    <div class="card-header">
        <div>
            <div class="card-title">In-app alerts</div>
            <div class="card-subtitle">These preferences only affect your own account. Security and account notices are always shown.</div>
        </div>
    </div>

    @foreach ($labels as $key => $label)
        <div class="settings-row" style="padding:12px 0;border-bottom:1px solid var(--divider);">
            <div>
                <div class="form-label" style="margin:0;">{{ $label }}</div>
                <div class="card-subtitle" style="margin-top:2px;">
                    {{ match ($key) {
                        'payment_received' => 'Successful payments and completed subscriptions.',
                        'refund_requested' => 'New refund requests that need review.',
                        'refund_updated' => 'Refund approval and rejection decisions.',
                        'network_alert' => 'Device sync failures and network health issues.',
                        'expiry_alert' => 'Subscriptions approaching their expiry date.',
                        default => 'System activity notifications.',
                    } }}
                </div>
            </div>
            <label class="toggle-switch {{ $preferences[$key] ? 'on' : '' }}" style="cursor:pointer;">
                <input type="checkbox" name="{{ $key }}" value="1" @checked($preferences[$key]) style="position:absolute;opacity:0;width:0;height:0;">
                <span class="sr-only">{{ $label }}</span>
            </label>
        </div>
    @endforeach

    <div class="modal-footer" style="padding:18px 0 0;border:0;">
        <button type="submit" class="btn btn-primary">Save Preferences</button>
    </div>
</form>
@endsection
