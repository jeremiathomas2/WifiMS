@extends('layouts.app')

@section('title', 'Payment Transactions')
@section('breadcrumb', 'Payment Transactions')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Payment Transactions</div>
        <div class="page-subtitle">All mobile money and voucher payments.</div>
    </div>
    <div class="page-actions">
        <a href="{{ route('billing.vouchers') }}" class="btn btn-secondary btn-sm"><i class="fas fa-ticket"></i> Vouchers</a>
    </div>
</div>

@if ($errors->has('payment'))
    <div class="auth-alert auth-alert-error" style="margin-bottom:16px;">{{ $errors->first('payment') }}</div>
@endif

<div class="stats-grid">
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-sack-dollar"></i></div>
        <div class="stat-label">Today's Revenue</div>
        <div class="stat-value">{{ \App\Support\Money::formatShort($stats['revenue_today']) }}</div>
        <div class="stat-change">{{ $stats['transactions_today'] }} transactions today</div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon blue"><i class="fas fa-receipt"></i></div>
        <div class="stat-label">Transactions Today</div>
        <div class="stat-value">{{ $stats['transactions_today'] }}</div>
        <div class="stat-change">All channels</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-icon yellow"><i class="fas fa-hourglass-half"></i></div>
        <div class="stat-label">Pending</div>
        <div class="stat-value">{{ $stats['pending'] }}</div>
        <div class="stat-change">Awaiting callback</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon purple"><i class="fas fa-circle-xmark"></i></div>
        <div class="stat-label">Failed</div>
        <div class="stat-value">{{ $stats['failed'] }}</div>
        <div class="stat-change">Retry available</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">New Purchase</div>
            <div class="card-subtitle">Select a subscriber, package and payment method.</div>
        </div>
    </div>
    <form method="POST" action="{{ route('billing.payments.store') }}" class="grid-2">
        @csrf
        <div>
            <label class="form-label">Subscriber</label>
            <select class="form-control" name="subscriber_id" required>
                <option value="">Select subscriber</option>
                @foreach (\App\Models\Subscriber::orderBy('name')->get() as $subscriber)
                    <option value="{{ $subscriber->id }}">{{ $subscriber->name }} ({{ $subscriber->phone }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Package</label>
            <select class="form-control" name="package_id" required>
                <option value="">Select package</option>
                @foreach (\App\Models\Package::where('is_active', true)->get() as $package)
                    <option value="{{ $package->id }}">{{ $package->name }} — TZS {{ number_format($package->price) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Payment Method</label>
            <select class="form-control" name="method_id" required>
                <option value="">Select method</option>
                @foreach ($methods as $method)
                    <option value="{{ $method->id }}">{{ $method->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-8" style="align-items:flex-end;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-money-bill-wave"></i> Charge Subscriber</button>
            <span class="card-subtitle">Payment is initiated via the configured gateway.</span>
        </div>
    </form>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>Tx ID</th><th>User</th><th>Amount</th><th>Method</th><th>Status</th><th>Paid At</th></tr></thead>
            <tbody>
                @forelse ($payments as $payment)
                    <tr>
                        <td>{{ $payment->reference }}</td>
                        <td>{{ $payment->subscriber?->name ?? '—' }}</td>
                        <td>{{ \App\Support\Money::format($payment->amount) }}</td>
                        <td>{{ $payment->method_name }}</td>
                        <td>
                            <span class="badge {{ $payment->status === 'success' ? 'badge-green' : ($payment->status === 'failed' ? 'badge-red' : 'badge-yellow') }}">
                                {{ ucfirst($payment->status) }}
                            </span>
                        </td>
                        <td>{{ $payment->paid_at?->format('M d H:i') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">No payments recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:12px 20px;">{{ $payments->links() }}</div>
</div>
@endsection
