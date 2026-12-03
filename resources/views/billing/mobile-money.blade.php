@extends('layouts.app')

@section('title', 'Mobile Money')
@section('breadcrumb', 'Mobile Money')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Mobile Money</div>
        <div class="page-subtitle">Collection channels, transaction health, and recent settlements.</div>
    </div>
    <div class="page-actions">
        <a href="{{ route('settings.integrations') }}" class="btn btn-secondary btn-sm"><i class="fas fa-gear"></i> Gateway settings</a>
        <a href="{{ route('billing.payments') }}" class="btn btn-primary btn-sm"><i class="fas fa-receipt"></i> All payments</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue"><i class="fas fa-mobile-screen"></i></div>
        <div class="stat-label">Active Channels</div>
        <div class="stat-value">{{ number_format($stats['channels']) }}</div>
        <div class="stat-change">Configured mobile money methods</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-coins"></i></div>
        <div class="stat-label">Collected Today</div>
        <div class="stat-value">{{ \App\Support\Money::formatShort($stats['collected_today']) }}</div>
        <div class="stat-change">Successful collections</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-icon yellow"><i class="fas fa-clock"></i></div>
        <div class="stat-label">Pending</div>
        <div class="stat-value">{{ number_format($stats['pending']) }}</div>
        <div class="stat-change">Awaiting provider confirmation</div>
    </div>
    <div class="stat-card red">
        <div class="stat-icon red"><i class="fas fa-circle-exclamation"></i></div>
        <div class="stat-label">Failed</div>
        <div class="stat-value">{{ number_format($stats['failed']) }}</div>
        <div class="stat-change">Provider or validation errors</div>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden;margin-bottom:18px;">
    <div class="card-header" style="padding:16px;">
        <div>
            <div class="card-title">Collection channels</div>
            <div class="card-subtitle">Aggregated from real payment records.</div>
        </div>
    </div>
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead>
                <tr>
                    <th>Channel</th>
                    <th>Status</th>
                    <th>Transactions</th>
                    <th>Revenue</th>
                    <th>Pending</th>
                    <th>Failed</th>
                    <th>Last Payment</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($methods as $method)
                    @php($row = $aggregates[$method->id] ?? null)
                    <tr>
                        <td>
                            <div style="font-weight:600;">{{ $method->name }}</div>
                            <div class="card-subtitle mono">{{ strtoupper($method->code) }}</div>
                        </td>
                        <td>
                            @if ($method->is_active)
                                <span class="badge badge-green">Active</span>
                            @else
                                <span class="badge badge-yellow">Inactive</span>
                            @endif
                        </td>
                        <td>{{ number_format((int) ($row->total_transactions ?? 0)) }}</td>
                        <td>{{ \App\Support\Money::format($row->revenue ?? 0) }}</td>
                        <td>{{ number_format((int) ($row->pending_count ?? 0)) }}</td>
                        <td>{{ number_format((int) ($row->failed_count ?? 0)) }}</td>
                        <td>{{ $row?->last_paid_at ? \Illuminate\Support\Carbon::parse($row->last_paid_at)->diffForHumans() : 'No payments yet' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;color:var(--text-muted);padding:24px;">
                            No mobile money channels are configured.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="card-header" style="padding:16px;">
        <div>
            <div class="card-title">Recent mobile money payments</div>
            <div class="card-subtitle">Latest 15 transactions across enabled and disabled channels.</div>
        </div>
    </div>
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Subscriber</th>
                    <th>Channel</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Paid At</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recentPayments as $payment)
                    <tr>
                        <td><span class="mono">{{ $payment->reference ?? '—' }}</span></td>
                        <td>{{ $payment->subscriber?->name ?? '—' }}</td>
                        <td>{{ $payment->method?->name ?? $payment->method_name ?? '—' }}</td>
                        <td>{{ \App\Support\Money::format($payment->amount) }}</td>
                        <td>
                            @if ($payment->status === \App\Models\Payment::STATUS_SUCCESS)
                                <span class="badge badge-green">Success</span>
                            @elseif ($payment->status === \App\Models\Payment::STATUS_PENDING)
                                <span class="badge badge-yellow">Pending</span>
                            @elseif ($payment->status === \App\Models\Payment::STATUS_REFUNDED)
                                <span class="badge badge-blue">Refunded</span>
                            @else
                                <span class="badge badge-red">{{ ucfirst($payment->status) }}</span>
                            @endif
                        </td>
                        <td>{{ $payment->paid_at?->format('d M Y H:i') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">
                            No mobile money payments have been recorded yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
