@extends('layouts.app')

@section('title', 'Integrations')
@section('breadcrumb', 'Integrations')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Integrations</div>
        <div class="page-subtitle">Manage billing, SMS, and device service integrations.</div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Payment Gateway</div>
                <div class="card-subtitle">Active driver used for mobile money collections.</div>
            </div>
        </div>
        <p class="card-subtitle mb-12">
            Current driver: <strong>{{ config('payment.gateway') }}</strong>
            @if (config('payment.gateway') === 'fake')
                — sandbox mode. Set <code>PAYMENT_GATEWAY=selcom</code> and the <code>SELCOM_*</code> env vars to go live.
            @else
                — Selcom Mobile aggregator (M-Pesa, Airtel, Tigo).
            @endif
        </p>
        <p class="card-subtitle">Callbacks are accepted at <code>/billing/payments/callback/{payment}</code>.</p>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">MikroTik RouterOS</div>
                <div class="card-subtitle">Native API client (port 8728 / 8729 TLS).</div>
            </div>
        </div>
        <p class="card-subtitle">Register routers under <a href="{{ route('network.devices') }}">Network → MikroTik Devices</a>. Credentials are stored encrypted.</p>
    </div>
</div>
@endsection
