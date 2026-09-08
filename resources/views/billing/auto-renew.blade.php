@extends('layouts.app')

@section('title', 'Auto-renew Subscriptions')
@section('breadcrumb', 'Auto-renew Subscriptions')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Auto-renew Subscriptions</div>
        <div class="page-subtitle">Subscribers who consented to automatic renewal on payment.</div>
    </div>
    <div class="page-actions">
        <a href="{{ route('billing.payments') }}" class="btn btn-secondary btn-sm"><i class="fas fa-receipt"></i> Payments</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-power-off"></i></div>
        <div class="stat-label">Auto-renew</div>
        <div class="stat-value">{{ $stats['enabled'] ? 'Enabled' : 'Disabled' }}</div>
        <div class="stat-change">{{ $stats['enabled'] ? 'billing:auto-renew runs hourly' : 'Change BILLING_AUTO_RENEW in env' }}</div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon blue"><i class="fas fa-clock"></i></div>
        <div class="stat-label">Renewal Window</div>
        <div class="stat-value">{{ $stats['window_hours'] }}h</div>
        <div class="stat-change">Charge when expiring soon</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-icon yellow"><i class="fas fa-rotate-right"></i></div>
        <div class="stat-label">Max Attempts</div>
        <div class="stat-value">{{ $stats['max_attempts'] }}</div>
        <div class="stat-change">Per renewal window</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon purple"><i class="fas fa-shield-halved"></i></div>
        <div class="stat-label">Grace Period</div>
        <div class="stat-value">{{ $stats['grace_hours'] }}h</div>
        <div class="stat-change">Keep service during pending charge</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Consenting Subscribers</h3>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Subscriber</th>
                    <th>Phone</th>
                    <th>Package</th>
                    <th>Expires</th>
                    <th>Status</th>
                    <th>Last Renewal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($subscriptions as $subscription)
                    <tr>
                        <td>{{ $subscription->subscriber?->name ?? '—' }}</td>
                        <td class="mono">{{ $subscription->subscriber?->phone ?? '—' }}</td>
                        <td>{{ $subscription->package?->name ?? '—' }}</td>
                        <td>{{ $subscription->expires_at->format('M d, Y H:i') }}</td>
                        <td>
                            @if ($subscription->status === 'active')
                                <span class="badge badge-success">Active</span>
                            @else
                                <span class="badge badge-danger">{{ ucfirst($subscription->status) }}</span>
                            @endif
                        </td>
                        <td>
                            @php
                                $last = $subscription->payments->sortByDesc('created_at')->first();
                            @endphp
                            @if ($last)
                                <span class="badge badge-{{ $last->status === 'success' ? 'success' : ($last->status === 'pending' ? 'warning' : 'danger') }}">
                                    {{ ucfirst($last->status) }}
                                </span>
                                <small class="text-muted">{{ $last->created_at->format('M d, H:i') }}</small>
                            @else
                                <small class="text-muted">No renewal yet</small>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">No auto-renew subscriptions yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $subscriptions->links() }}</div>
</div>
@endsection