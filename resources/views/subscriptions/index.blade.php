@extends('layouts.app')

@section('title', 'Subscription Overview')
@section('breadcrumb', 'Subscription Overview')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Subscription Overview</div>
        <div class="page-subtitle">Track package performance and renewal distribution.</div>
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success"><i class="fas fa-circle-check"></i> {{ session('status') }}</div>
@endif

@error('subscription')
    <div class="alert alert-error"><i class="fas fa-circle-exclamation"></i> {{ $message }}</div>
@enderror

@if ($stats['active_packages'] === 0)
    <div class="alert alert-warning"><i class="fas fa-circle-info"></i> No active packages yet. Create a package to start selling subscriptions.</div>
@endif

<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue"><i class="fas fa-layer-group"></i></div>
        <div class="stat-label">Active Packages</div>
        <div class="stat-value">{{ number_format($stats['active_packages']) }}</div>
        <div class="stat-change">Current catalog</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-sun"></i></div>
        <div class="stat-label">Daily Users</div>
        <div class="stat-value">{{ number_format($stats['daily_users']) }}</div>
        <div class="stat-change">Active daily plans</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon purple"><i class="fas fa-calendar-week"></i></div>
        <div class="stat-label">Weekly Users</div>
        <div class="stat-value">{{ number_format($stats['weekly_users']) }}</div>
        <div class="stat-change">Active weekly plans</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-icon yellow"><i class="fas fa-calendar-days"></i></div>
        <div class="stat-label">Monthly Users</div>
        <div class="stat-value">{{ number_format($stats['monthly_users']) }}</div>
        <div class="stat-change">Active monthly plans</div>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="card-header" style="padding:16px 20px 0;">
        <div>
            <div class="card-title">Package Performance</div>
            <div class="card-subtitle">Subscribers, active sessions, and renewal rates per package.</div>
        </div>
    </div>
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>Package</th><th>Subscribers</th><th>Active</th><th>Avg Revenue</th><th>Renewal Rate</th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $row['name'] }}</td>
                        <td>{{ number_format($row['subscribers']) }}</td>
                        <td>{{ number_format($row['active']) }}</td>
                        <td>{{ \App\Support\Money::format($row['avg_revenue']) }}</td>
                        <td>
                            <span class="badge {{ $row['renewal_rate'] >= 70 ? 'badge-green' : ($row['renewal_rate'] >= 40 ? 'badge-blue' : 'badge-yellow') }}">
                                {{ number_format($row['renewal_rate'], 1) }}%
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:24px;">No packages yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="card-header" style="padding:16px 20px 0;">
        <div>
            <div class="card-title">Subscriptions</div>
            <div class="card-subtitle">Manage individual subscriptions, renewals, and cancellations.</div>
        </div>
    </div>
    <form method="GET" action="{{ route('subscriptions.index') }}" class="flex gap-8" style="padding:12px 20px 4px;">
        <select class="form-control" name="status" style="max-width:180px;">
            <option value="">All statuses</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="expired" @selected(request('status') === 'expired')>Expired</option>
            <option value="void" @selected(request('status') === 'void')>Void</option>
        </select>
        <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-filter"></i> Filter</button>
        @if (request()->filled('status'))
            <a href="{{ route('subscriptions.index') }}" class="btn btn-secondary btn-sm"><i class="fas fa-xmark"></i> Clear</a>
        @endif
    </form>
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>Subscriber</th><th>Package</th><th>Starts</th><th>Expires</th><th>Amount</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
            <tbody>
                @forelse ($subscriptions as $subscription)
                    <tr>
                        <td>{{ $subscription->subscriber?->name ?? '—' }}</td>
                        <td>{{ $subscription->package?->name ?? '—' }}</td>
                        <td>{{ $subscription->starts_at->format('M d, H:i') }}</td>
                        <td>{{ $subscription->expires_at->format('M d, H:i') }}</td>
                        <td>{{ \App\Support\Money::format($subscription->amount) }}</td>
                        <td>
                            <span class="badge {{ $subscription->isActive() ? 'badge-green' : ($subscription->status === 'expired' ? 'badge-red' : 'badge-gray') }}">
                                {{ $subscription->isActive() ? 'Active' : ucfirst($subscription->status) }}
                            </span>
                        </td>
                        <td>
                            @auth
                                @if (auth()->user()->isAdmin())
                                    <x-table-actions :label="'Actions for '.($subscription->subscriber?->name ?? 'subscription')">
                                        <button type="button" class="btn btn-secondary btn-sm" data-url="{{ route('subscriptions.extend', $subscription) }}" onclick="openExtendModal(this, {{ $subscription->id }}, '{{ addslashes($subscription->subscriber?->name ?? '') }}')"><i class="fas fa-calendar-plus"></i> Extend</button>
                                        @if ($subscription->isActive())
                                            <form method="POST" action="{{ route('subscriptions.cancel', $subscription) }}" data-confirm="Cancel this subscription for {{ $subscription->subscriber?->name }}?" data-confirm-title="Cancel subscription" data-confirm-ok="Cancel subscription">
                                                @csrf
                                                <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-ban"></i> Cancel</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('subscriptions.destroy', $subscription) }}" data-confirm="Delete this subscription for {{ $subscription->subscriber?->name }}?" data-confirm-title="Delete subscription" data-confirm-ok="Delete" data-confirm-danger>
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i> Delete</button>
                                        </form>
                                    </x-table-actions>
                                @endif
                            @endauth
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:24px;">No subscriptions found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $subscriptions->links() }}
</div>
@endsection

@auth
    @if (auth()->user()->isAdmin())
        <div class="modal-overlay" id="extendSubscriptionModal">
            <div class="modal">
                <form method="POST" id="extendSubscriptionForm" action="#">
                    @csrf
                    <div class="modal-header"><div class="modal-title">Extend Subscription</div><button type="button" class="modal-close" onclick="closeModal('extendSubscriptionModal')"><i class="fas fa-times"></i></button></div>
                    <div class="modal-body">
                        <p class="mb-12" id="extendSubscriptionLabel" style="color:var(--text-muted);font-size:13px;">Add a package duration to this subscription.</p>
                        <div class="mb-12"><label class="form-label">Extend By</label>
                            <select class="form-control" name="package_id" required>
                                @foreach ($packages as $package)
                                    <option value="{{ $package->id }}">{{ $package->name }} — {{ $package->duration_label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary" onclick="closeModal('extendSubscriptionModal')">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-calendar-plus"></i> Extend</button></div>
                </form>
            </div>
        </div>
    @endif
@endauth
