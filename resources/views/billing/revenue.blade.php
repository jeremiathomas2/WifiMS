@extends('layouts.app')

@section('title', 'Revenue')
@section('breadcrumb', 'Revenue')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Revenue</div>
        <div class="page-subtitle">Review income by branch, product mix, and collection channel.</div>
    </div>
    <div class="page-actions">
        <a href="{{ route('reports.revenue.csv') }}" class="btn btn-secondary btn-sm"><i class="fas fa-download"></i> Export CSV</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-sack-dollar"></i></div>
        <div class="stat-label">Total Revenue</div>
        <div class="stat-value">{{ \App\Support\Money::formatShort($stats['total_revenue']) }}</div>
        <div class="stat-change">All time</div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon blue"><i class="fas fa-receipt"></i></div>
        <div class="stat-label">Successful Payments</div>
        <div class="stat-value">{{ number_format($stats['success_payments']) }}</div>
        <div class="stat-change">All channels</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon purple"><i class="fas fa-money-bill-transfer"></i></div>
        <div class="stat-label">Average Ticket</div>
        <div class="stat-value">{{ \App\Support\Money::format($stats['avg_ticket']) }}</div>
        <div class="stat-change">This month</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-icon yellow"><i class="fas fa-rotate-left"></i></div>
        <div class="stat-label">Refunded</div>
        <div class="stat-value">{{ \App\Support\Money::formatShort($stats['refunded']) }}</div>
        <div class="stat-change">Approved refunds</div>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="card-header" style="padding:16px 20px 0;">
        <div>
            <div class="card-title">Monthly Revenue (6 months)</div>
        </div>
    </div>
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>Month</th><th>Revenue</th></tr></thead>
            <tbody>
                @foreach ($monthly as $row)
                    <tr>
                        <td>{{ $row['label'] }}</td>
                        <td>{{ \App\Support\Money::format($row['revenue']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="grid-2">
    <div class="card" style="padding:0;overflow:hidden;">
        <div class="card-header" style="padding:16px 20px 0;">
            <div>
                <div class="card-title">By Branch</div>
            </div>
        </div>
        <div class="table-wrapper" style="border:none;">
            <table>
                <thead><tr><th>Branch</th><th>Subscribers</th><th>Revenue</th></tr></thead>
                <tbody>
                    @forelse ($byBranch as $row)
                        <tr><td>{{ $row['name'] }}</td><td>{{ number_format($row['subscribers']) }}</td><td>{{ \App\Support\Money::format($row['revenue']) }}</td></tr>
                    @empty
                        <tr><td colspan="3" style="text-align:center;color:var(--text-muted);">No branches.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card" style="padding:0;overflow:hidden;">
        <div class="card-header" style="padding:16px 20px 0;">
            <div>
                <div class="card-title">By Package</div>
            </div>
        </div>
        <div class="table-wrapper" style="border:none;">
            <table>
                <thead><tr><th>Package</th><th>Subscriptions</th><th>Revenue</th></tr></thead>
                <tbody>
                    @forelse ($byPackage as $row)
                        <tr><td>{{ $row['name'] }}</td><td>{{ number_format($row['subscriptions']) }}</td><td>{{ \App\Support\Money::format($row['revenue']) }}</td></tr>
                    @empty
                        <tr><td colspan="3" style="text-align:center;color:var(--text-muted);">No packages.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="card-header" style="padding:16px 20px 0;">
        <div>
            <div class="card-title">By Channel</div>
        </div>
    </div>
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>Channel</th><th>Transactions</th><th>Revenue</th></tr></thead>
            <tbody>
                @forelse ($byChannel as $row)
                    <tr><td>{{ $row['name'] }}</td><td>{{ number_format($row['count']) }}</td><td>{{ \App\Support\Money::format($row['revenue']) }}</td></tr>
                @empty
                    <tr><td colspan="3" style="text-align:center;color:var(--text-muted);">No channels.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
