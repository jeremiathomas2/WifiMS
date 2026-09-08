@extends('layouts.app')

@section('title', 'Dashboard')
@section('breadcrumb', 'Dashboard')

@section('content')
@include('partials.dashboard-styles')
<div class="page-header">
    <div>
        <div class="page-title">Dashboard</div>
        <div class="page-subtitle">Welcome back, {{ auth()->user()->name }} - here's what is happening today.</div>
    </div>
    <div class="page-actions">
        <div class="range-switch" id="rangeSwitch">
            @foreach ([7, 30, 90, 365] as $days)
                <button type="button" class="range-btn {{ $aggregate['range'] === $days ? 'active' : '' }}" data-range="{{ $days }}">{{ $days }}d</button>
            @endforeach
        </div>
        <a href="{{ route('reports.revenue.csv') }}" class="btn btn-secondary btn-sm"><i class="fas fa-download"></i> Export</a>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('addUserModal')"><i class="fas fa-plus"></i> New User</button>
    </div>
</div>

@php
    $growth = $stats['revenue_last_month'] > 0
        ? round((($stats['revenue_month'] - $stats['revenue_last_month']) / $stats['revenue_last_month']) * 100, 1)
        : 0.0;
@endphp

<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue"><i class="fas fa-users"></i></div>
        <div class="stat-label">Total Subscribers</div>
        <div class="stat-value" data-count="{{ $stats['total_subscribers'] }}">0</div>
        <div class="stat-change">{{ number_format($stats['active_subscribers']) }} active now</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-wifi"></i></div>
        <div class="stat-label">Active Subscriptions</div>
        <div class="stat-value" data-count="{{ $stats['active_subscriptions'] }}">0</div>
        <div class="stat-change">{{ $stats['expiring_today'] }} expiring today &middot; {{ $aggregate['expiring']['week'] }} this week</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-icon yellow"><i class="fas fa-money-bill-wave"></i></div>
        <div class="stat-label">Revenue This Month</div>
        <div class="stat-value" data-count="{{ round($stats['revenue_month']) }}" data-money>0</div>
        <div class="stat-change">{{ $growth >= 0 ? '+' : '' }}{{ $growth }}% vs last month</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon purple"><i class="fas fa-router"></i></div>
        <div class="stat-label">Network Devices</div>
        <div class="stat-value" data-count="{{ $stats['routers'] }}">0</div>
        <div class="stat-change">{{ $aggregate['network']['online'] }} online &middot; {{ $aggregate['network']['access_points'] }} APs</div>
    </div>
</div>

<div class="live-strip">
    <div class="live-item"><span class="live-dot"></span><span>Today:</span><strong id="liveRevenue">{{ \App\Support\Money::formatShort($live['today_revenue']) }}</strong></div>
    <div class="live-item"><i class="fas fa-coins"></i><span>{{ $live['today_payments'] }} payments</span></div>
    <div class="live-item"><i class="fas fa-signal"></i><span>{{ $live['active_subscribers_now'] }} active now</span></div>
    <div class="live-item recent-mini"><i class="fas fa-bolt"></i><span id="liveLatest">{{ $live['recent']->first()['subscriber'] ?? 'No payments yet' }}</span></div>
</div>

<div class="analytics-grid">
    <div class="panel-8">
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Revenue Trend</div>
                    <div class="card-subtitle" id="revenueSubtitle">Daily revenue over the selected period.</div>
                </div>
                <div class="legend-inline"><span class="leg current"></span> This period <span class="leg prev"></span> Previous</div>
            </div>
            <div class="chart-box" id="revenueChart"></div>
        </div>
    </div>
    <div class="panel-4">
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">New Subscribers</div>
                    <div class="card-subtitle" id="signupsTotal">0 signups in period.</div>
                </div>
            </div>
            <div class="chart-box" id="signupsChart"></div>
        </div>
    </div>
    <div class="panel-4">
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Payment Methods</div>
                    <div class="card-subtitle">Share of collected revenue.</div>
                </div>
            </div>
            <div class="chart-box" id="methodsChart"></div>
        </div>
    </div>
    <div class="panel-4">
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Package Distribution</div>
                    <div class="card-subtitle">Active subscriptions per package.</div>
                </div>
            </div>
            <div class="chart-box" id="packagesChart"></div>
        </div>
    </div>
    <div class="panel-4">
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Network Pulse</div>
                    <div class="card-subtitle">Live throughput across access points (24h).</div>
                </div>
            </div>
            <div class="chart-box" id="networkChart">
                @if (! $aggregate['network']['throughput']['present'])
                    <div class="empty-chart">
                        <i class="fas fa-chart-area"></i>
                        <p>No network usage recorded yet.<br><span>Usage snapshots populate this panel automatically.</span></p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="analytics-grid">
    <div class="panel-8">
        <div class="card" style="padding:0;overflow:hidden;">
            <div class="card-header" style="padding:16px 20px 0;">
                <div>
                    <div class="card-title">Recent Payments</div>
                    <div class="card-subtitle">Latest transactions across all channels.</div>
                </div>
                <a href="{{ route('billing.payments') }}" class="btn btn-secondary btn-sm">View all</a>
            </div>
            <div class="table-wrapper" style="border:none;">
                <table>
                    <thead><tr><th>User</th><th>Amount</th><th>Package</th><th>Method</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($recentPayments as $payment)
                            <tr>
                                <td>{{ $payment->subscriber?->name ?? '—' }}</td>
                                <td>{{ \App\Support\Money::format($payment->amount) }}</td>
                                <td><span class="badge badge-blue">{{ $payment->subscription?->package?->name ?? '—' }}</span></td>
                                <td>{{ $payment->method_name }}</td>
                                <td>
                                    <span class="badge {{ $payment->status === 'success' ? 'badge-green' : ($payment->status === 'failed' ? 'badge-red' : 'badge-yellow') }}">
                                        {{ ucfirst($payment->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:24px;">No payments yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="panel-4">
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Expiring Soon</div>
                    <div class="card-subtitle">Subscriptions nearing expiry.</div>
                </div>
            </div>
            <div class="expiry-list">
                <div class="expiry-row"><div class="expiry-label"><i class="fas fa-hourglass-end"></i> Today</div><span class="badge badge-yellow">{{ $aggregate['expiring']['today'] }}</span></div>
                <div class="expiry-row"><div class="expiry-label"><i class="fas fa-calendar-day"></i> Next 7 days</div><span class="badge badge-orange">{{ $aggregate['expiring']['week'] }}</span></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.45.2/dist/apexcharts.min.js"></script>
<script>
    window.dashboardData = @json([
        'aggregate' => $aggregate,
        'live' => $live,
    ]);
</script>
<script src="{{ asset('assets/js/dashboard.js') }}?v={{ filemtime(public_path('assets/js/dashboard.js')) }}"></script>
@endpush