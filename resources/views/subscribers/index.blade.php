@extends('layouts.app')

@section('title', 'All Subscribers')
@section('breadcrumb', 'All Subscribers')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">All Subscribers</div>
        <div class="page-subtitle">Manage all registered users and their access.</div>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('addUserModal')"><i class="fas fa-user-plus"></i> Add User</button>
    </div>
</div>

@php
    $activeSubs = $counts['active'];
    $total = $counts['total'];
@endphp

<div class="stats-grid">
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-user-check"></i></div>
        <div class="stat-label">Active Accounts</div>
        <div class="stat-value">{{ number_format($activeSubs) }}</div>
        <div class="stat-change">{{ $total > 0 ? round(($activeSubs / $total) * 100) : 0 }}% of subscribers</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-icon yellow"><i class="fas fa-clock"></i></div>
        <div class="stat-label">Expired</div>
        <div class="stat-value">{{ number_format($counts['expired']) }}</div>
        <div class="stat-change">Awaiting renewal</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon purple"><i class="fas fa-mobile-screen"></i></div>
        <div class="stat-label">Total Records</div>
        <div class="stat-value">{{ number_format($total) }}</div>
        <div class="stat-change">All subscribers</div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon blue"><i class="fas fa-building"></i></div>
        <div class="stat-label">Branches</div>
        <div class="stat-value">{{ $branches->count() }}</div>
        <div class="stat-change">Covered sites</div>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <form method="GET" action="{{ route('subscribers.index') }}" class="flex gap-8" style="padding:16px 20px 0;">
        <input class="form-control" type="text" name="search" value="{{ request('search') }}" placeholder="Search by name, phone or email" style="max-width:320px;">
        <select class="form-control" name="branch_id" style="max-width:200px;">
            <option value="">All branches</option>
            @foreach ($branches as $branch)
                <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
            @endforeach
        </select>
        <button class="btn btn-secondary btn-sm" type="submit"><i class="fas fa-filter"></i> Filter</button>
    </form>
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>User</th><th>Phone</th><th>Plan</th><th>Expiry</th><th>Branch</th><th>Status</th><th>Speed Cap</th><th class="text-right">Actions</th></tr></thead>
            <tbody>
                @forelse ($subscribers as $subscriber)
                    @php
                        $subscription = $subscriber->subscriptions()->latest('expires_at')->first();
                        $active = $subscription !== null && $subscription->isActive();
                        $status = $subscriber->status === 'blocked' ? 'Blocked' : ($subscriber->status === 'suspended' ? 'Suspended' : ($active ? 'Active' : 'Expired'));
                        $statusClass = $subscriber->status === 'blocked' ? 'badge-red' : ($subscriber->status === 'suspended' ? 'badge-yellow' : ($active ? 'badge-green' : 'badge-gray'));
                    @endphp
                    <tr>
                        <td>{{ $subscriber->name }}</td>
                        <td>{{ $subscriber->phone }}</td>
                        <td>{{ $subscription?->package?->name ?? '—' }}</td>
                        <td>{{ $subscription?->expires_at?->format('M d H:i') ?? '—' }}</td>
                        <td>{{ $subscriber->branch?->name ?? '—' }}</td>
                        <td>
                            <span class="badge {{ $statusClass }}">{{ $status }}</span>
                        </td>
                        <td>{{ $subscriber->speed_limit_mbps !== null ? number_format((float) $subscriber->speed_limit_mbps, 2).' Mbps' : '—' }}</td>
                        <td>
                            @if (auth()->user()->isAdmin())
                                <x-table-actions :label="'Actions for '.$subscriber->name">
                                    @if ($subscriber->status === 'blocked')
                                        <form method="POST" action="{{ route('subscribers.unblock', $subscriber) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-unlock"></i> Unblock</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('subscribers.block', $subscriber) }}" data-confirm="Block {{ $subscriber->name }} and kick live sessions?" data-confirm-title="Block subscriber" data-confirm-ok="Block" data-confirm-danger>
                                            @csrf
                                            <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-ban"></i> Block subscriber</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('subscribers.kick', $subscriber) }}" data-confirm="Kick live sessions for {{ $subscriber->name }}?" data-confirm-title="Kick sessions" data-confirm-ok="Kick sessions">
                                        @csrf
                                        <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-user-slash"></i> Kick sessions</button>
                                    </form>
                                    <form method="POST" action="{{ route('subscribers.destroy', $subscriber) }}" data-confirm="Delete {{ $subscriber->name }}?" data-confirm-title="Delete subscriber" data-confirm-ok="Delete" data-confirm-danger>
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i> Delete subscriber</button>
                                    </form>
                                </x-table-actions>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:24px;">No subscribers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $subscribers->links() }}
</div>
@endsection
