@extends('layouts.app')

@section('title', 'Analytics')
@section('breadcrumb', 'Analytics')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Analytics</div>
        <div class="page-subtitle">Deep insights into network and subscription performance.</div>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue"><i class="fas fa-id-card"></i></div>
        <div class="stat-label">Active Subscriptions</div>
        <div class="stat-value">{{ number_format($stats['active_subscriptions']) }}</div>
        <div class="stat-change">Currently valid plans</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-redo"></i></div>
        <div class="stat-label">Renewal Rate</div>
        <div class="stat-value">{{ $stats['renewal_rate'] }}%</div>
        <div class="stat-change">Subscribers with 2+ plans</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon purple"><i class="fas fa-user-plus"></i></div>
        <div class="stat-label">New Users Today</div>
        <div class="stat-value">{{ $stats['new_users_today'] }}</div>
        <div class="stat-change">{{ $stats['success_rate'] }}% payment success rate (30d)</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-icon yellow"><i class="fas fa-bolt"></i></div>
        <div class="stat-label">Peak Payment Hour</div>
        <div class="stat-value">{{ $stats['peak_hour'] }}</div>
        <div class="stat-change">Last 30 days</div>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="card-header" style="padding:16px 20px 0;">
        <div>
            <div class="card-title">Last 7 Days</div>
            <div class="card-subtitle">Signups and successful payments per day.</div>
        </div>
    </div>
    <div class="chart-legend">
        <span class="chart-legend-item"><span class="legend-dot" style="background:linear-gradient(180deg,#4ade80,#16a34a);"></span>Signups</span>
        <span class="chart-legend-item"><span class="legend-dot" style="background:linear-gradient(180deg,var(--brand-primary),var(--brand-secondary));"></span>Payments</span>
    </div>
    <div class="chart-group">
        @php
            $max = max(1, $chart->max('signups'), $chart->max('payments'));
        @endphp
        @foreach ($chart as $index => $row)
            <div class="chart-col" title="{{ $row['label'] }} — {{ $row['signups'] }} signups, {{ $row['payments'] }} payments">
                <div class="chart-values" style="display:flex;gap:4px;width:100%;max-width:56px;">
                    <div class="chart-value" style="flex:1;text-align:center;">{{ $row['signups'] }}</div>
                    <div class="chart-value" style="flex:1;text-align:center;">{{ $row['payments'] }}</div>
                </div>
                <div class="chart-bars-group">
                    <div class="chart-bar signup" style="height:{{ $row['signups'] > 0 ? ($row['signups'] / $max) * 100 : 0 }}%;"></div>
                    <div class="chart-bar payment" style="height:{{ $row['payments'] > 0 ? ($row['payments'] / $max) * 100 : 0 }}%;"></div>
                </div>
                <div class="chart-day">{{ $row['label'] }}</div>
            </div>
        @endforeach
    </div>
</div>
@endsection
