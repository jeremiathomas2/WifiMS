@extends('layouts.app')

@section('title', 'Refunds')
@section('breadcrumb', 'Refunds')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Refunds</div>
        <div class="page-subtitle">Track refund requests, approvals, and reconciliation outcomes.</div>
    </div>
</div>

@if ($errors->has('refund'))
    <div class="auth-alert auth-alert-error" style="margin-bottom:16px;">{{ $errors->first('refund') }}</div>
@endif

<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue"><i class="fas fa-hourglass-half"></i></div>
        <div class="stat-label">Pending</div>
        <div class="stat-value">{{ $stats['pending'] }}</div>
        <div class="stat-change">Awaiting approval</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-circle-check"></i></div>
        <div class="stat-label">Approved</div>
        <div class="stat-value">{{ $stats['approved'] }}</div>
        <div class="stat-change">Reconciled</div>
    </div>
    <div class="stat-card red">
        <div class="stat-icon red"><i class="fas fa-circle-xmark"></i></div>
        <div class="stat-label">Rejected</div>
        <div class="stat-value">{{ $stats['rejected'] }}</div>
        <div class="stat-change">Declined</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon purple"><i class="fas fa-money-bill-wave"></i></div>
        <div class="stat-label">Refunded Value</div>
        <div class="stat-value">{{ \App\Support\Money::formatShort($stats['total_amount']) }}</div>
        <div class="stat-change">Approved total</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Request Refund</div>
            <div class="card-subtitle">Pick a successful payment to refund.</div>
        </div>
    </div>
    <form method="POST" action="{{ route('billing.refunds.store') }}" class="grid-2">
        @csrf
        <div>
            <label class="form-label">Payment</label>
            <select class="form-control" name="payment_id" required>
                <option value="">Select payment</option>
                @foreach ($successfulPayments as $payment)
                    <option value="{{ $payment->id }}">{{ $payment->reference }} — {{ $payment->subscriber?->name ?? '—' }} — {{ \App\Support\Money::format($payment->amount) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Amount</label>
            <input class="form-control" type="number" step="0.01" name="amount" placeholder="Amount to refund" required>
        </div>
        <div>
            <label class="form-label">Reason</label>
            <input class="form-control" type="text" name="reason" placeholder="Reason for refund">
        </div>
        <div class="flex gap-8" style="align-items:flex-end;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-rotate-left"></i> Submit Request</button>
        </div>
    </form>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>Payment</th><th>Subscriber</th><th>Amount</th><th>Reason</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
            <tbody>
                @forelse ($refunds as $refund)
                    <tr>
                        <td>{{ $refund->payment->reference }}</td>
                        <td>{{ $refund->payment->subscriber?->name ?? '—' }}</td>
                        <td>{{ \App\Support\Money::format($refund->amount) }}</td>
                        <td>{{ $refund->reason }}</td>
                        <td>
                            <span class="badge {{ $refund->status === 'approved' ? 'badge-green' : ($refund->status === 'rejected' ? 'badge-red' : 'badge-yellow') }}">
                                {{ ucfirst($refund->status) }}
                            </span>
                        </td>
                        <td>
                            @if ($refund->status === 'pending' && auth()->user()->isAdmin())
                                <x-table-actions :label="'Actions for refund '.$refund->payment->reference">
                                    <form method="POST" action="{{ route('billing.refunds.approve', $refund) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-check"></i> Approve refund</button>
                                    </form>
                                    <form method="POST" action="{{ route('billing.refunds.reject', $refund) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-xmark"></i> Reject refund</button>
                                    </form>
                                </x-table-actions>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">No refunds yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $refunds->links() }}
</div>
@endsection
