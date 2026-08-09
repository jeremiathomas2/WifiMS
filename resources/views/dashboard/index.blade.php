@extends('layouts.app')

@section('title', 'Dashboard')
@section('breadcrumb', 'Dashboard')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Dashboard</div>
        <div class="page-subtitle">Welcome back, {{ auth()->user()->name }} - here's what is happening today.</div>
    </div>
    <div class="page-actions">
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
        <div class="stat-value">{{ number_format($stats['total_subscribers']) }}</div>
        <div class="stat-change">{{ number_format($stats['active_subscribers']) }} active now</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-wifi"></i></div>
        <div class="stat-label">Active Subscriptions</div>
        <div class="stat-value">{{ number_format($stats['active_subscriptions']) }}</div>
        <div class="stat-change">{{ $stats['expiring_today'] }} expiring today</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-icon yellow"><i class="fas fa-money-bill-wave"></i></div>
        <div class="stat-label">Revenue This Month</div>
        <div class="stat-value">{{ \App\Support\Money::formatShort($stats['revenue_month']) }}</div>
        <div class="stat-change">{{ $growth >= 0 ? '+' : '' }}{{ $growth }}% vs last month</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon purple"><i class="fas fa-router"></i></div>
        <div class="stat-label">MikroTik Devices</div>
        <div class="stat-value">{{ $stats['routers'] }}</div>
        <div class="stat-change">Registered routers</div>
    </div>
</div>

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
@endsection
