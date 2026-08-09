@extends('layouts.app')

@section('title', 'Active Subscribers')
@section('breadcrumb', 'Active Subscribers')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Active Subscribers</div>
        <div class="page-subtitle">Monitor currently valid plans and connected devices.</div>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('addUserModal')"><i class="fas fa-user-plus"></i> Add User</button>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>User</th><th>Phone</th><th>Branch</th><th>Plan</th><th>Expires</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($subscribers as $subscriber)
                    @php
                        $subscription = $subscriber->subscriptions()->where('status', 'active')->where('expires_at', '>', now())->latest('expires_at')->first();
                    @endphp
                    <tr>
                        <td>{{ $subscriber->name }}</td>
                        <td>{{ $subscriber->phone }}</td>
                        <td>{{ $subscriber->branch?->name ?? '—' }}</td>
                        <td>{{ $subscription?->package?->name ?? '—' }}</td>
                        <td>{{ $subscription?->expires_at?->format('M d H:i') ?? '—' }}</td>
                        <td><span class="badge badge-green">Active</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">No active subscribers.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:12px 20px;">{{ $subscribers->links() }}</div>
</div>
@endsection
