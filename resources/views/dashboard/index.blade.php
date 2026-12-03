@extends('layouts.app')

@section('title', 'Dashboard')
@section('breadcrumb', 'Dashboard')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/analytics.css') }}?v={{ filemtime(public_path('assets/css/analytics.css')) }}" data-pjax-asset="1">
@endpush

@section('content')
@php
    $kpis = $aggregate['kpis'];
    $meta = $aggregate['meta'];
    $currency = $meta['currency'] ?? 'TZS';
    $formatKpi = function (array $kpi): string {
        return match ($kpi['format']) {
            'currency' => \App\Support\Money::formatShort($kpi['value']),
            'percent' => number_format((float) $kpi['value'], 1).'%',
            default => number_format((float) $kpi['value']),
        };
    };
    $formatChange = function (array $kpi): string {
        if ($kpi['change'] === null) {
            return $kpi['value'] > 0 ? 'New in this period' : 'No activity yet';
        }

        return ($kpi['change'] > 0 ? '+' : '').number_format($kpi['change'], 1).'% vs previous';
    };
    $exportQuery = array_filter([
        'preset' => $meta['preset'],
        'from' => $meta['preset'] === 'custom' ? $meta['from_date'] : null,
        'to' => $meta['preset'] === 'custom' ? $meta['to_date'] : null,
        'branch_id' => $filters['branch_id'] ?? null,
        'package_id' => $filters['package_id'] ?? null,
        'method_id' => $filters['method_id'] ?? null,
        'status' => $filters['status'] ?? null,
    ], fn ($value) => $value !== null && $value !== '');
@endphp

<div class="page-header page-header-analytics">
    <div>
        <div class="page-title">Dashboard</div>
        <div class="page-subtitle">Welcome back, {{ auth()->user()->name }}. Here is the operational picture for {{ $meta['label'] }}.</div>
        <div class="analytics-period-label"><i class="fas fa-calendar-range"></i> <span id="periodLabel">{{ $meta['label'] }}</span> <span class="analytics-comparison-label" id="comparisonLabel">Compared with {{ $meta['previous_label'] }}</span></div>
    </div>
    <div class="page-actions">
        <a href="{{ route('reports.revenue.csv') }}" class="btn btn-secondary btn-sm"><i class="fas fa-file-csv"></i> Revenue CSV</a>
        <a href="{{ route('dashboard.analytics.export', array_merge($exportQuery, ['dataset' => 'packages'])) }}" class="btn btn-secondary btn-sm" id="exportLink"><i class="fas fa-download"></i> Export analytics</a>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('addUserModal')"><i class="fas fa-user-plus"></i> New subscriber</button>
    </div>
</div>

<form class="card analytics-toolbar" id="analyticsFilters" method="GET" action="{{ route('dashboard') }}">
    <div class="analytics-toolbar-row">
        <div class="filter-field">
            <label class="form-label" for="presetFilter">Period</label>
            <select class="form-control" id="presetFilter" name="preset">
                @foreach ([
                    'today' => 'Today',
                    'yesterday' => 'Yesterday',
                    'last_7_days' => 'Last 7 days',
                    'last_30_days' => 'Last 30 days',
                    'last_90_days' => 'Last 90 days',
                    'last_365_days' => 'Last 365 days',
                    'this_month' => 'This month',
                    'last_month' => 'Last month',
                    'this_year' => 'This year',
                    'last_year' => 'Last year',
                    'custom' => 'Custom range',
                ] as $value => $label)
                    <option value="{{ $value }}" @selected($meta['preset'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-field analytics-custom-dates {{ $meta['preset'] === 'custom' ? '' : 'is-hidden' }}">
            <label class="form-label" for="fromFilter">From</label>
            <input class="form-control" type="date" id="fromFilter" name="from" value="{{ $meta['from_date'] }}">
        </div>
        <div class="filter-field analytics-custom-dates {{ $meta['preset'] === 'custom' ? '' : 'is-hidden' }}">
            <label class="form-label" for="toFilter">To</label>
            <input class="form-control" type="date" id="toFilter" name="to" value="{{ $meta['to_date'] }}">
        </div>
        <div class="filter-field">
            <label class="form-label" for="branchFilter">Branch</label>
            <select class="form-control" id="branchFilter" name="branch_id">
                <option value="">All branches</option>
                @foreach ($filterOptions['branches'] as $branch)
                    <option value="{{ $branch->id }}" @selected((int) ($filters['branch_id'] ?? 0) === $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-field">
            <label class="form-label" for="packageFilter">Package</label>
            <select class="form-control" id="packageFilter" name="package_id">
                <option value="">All packages</option>
                @foreach ($filterOptions['packages'] as $package)
                    <option value="{{ $package->id }}" @selected((int) ($filters['package_id'] ?? 0) === $package->id)>{{ $package->name }}{{ $package->is_active ? '' : ' (inactive)' }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-field">
            <label class="form-label" for="methodFilter">Channel</label>
            <select class="form-control" id="methodFilter" name="method_id">
                <option value="">All channels</option>
                @foreach ($filterOptions['methods'] as $method)
                    <option value="{{ $method->id }}" @selected((int) ($filters['method_id'] ?? 0) === $method->id)>{{ $method->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-field">
            <label class="form-label" for="statusFilter">Payment status</label>
            <select class="form-control" id="statusFilter" name="status">
                <option value="">All statuses</option>
                @foreach ($filterOptions['statuses'] as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="analytics-toolbar-row analytics-toolbar-actions">
        <label class="auth-checkbox analytics-compare">
            <input type="checkbox" name="compare" value="1" checked>
            <span>Show previous period comparison</span>
        </label>
        <div class="analytics-toolbar-buttons">
            <button type="button" class="btn btn-secondary btn-sm" id="resetFilters"><i class="fas fa-rotate-left"></i> Reset</button>
            <button type="button" class="btn btn-secondary btn-sm" id="refreshAnalytics"><i class="fas fa-rotate"></i> Refresh</button>
            <button type="submit" class="btn btn-primary btn-sm">Apply filters</button>
        </div>
    </div>
</form>

<div class="stats-grid kpi-grid" id="kpiGrid">
    @foreach ([
        'revenue' => ['Revenue', 'fa-sack-dollar', 'green'],
        'successful_payments' => ['Successful payments', 'fa-circle-check', 'blue'],
        'new_subscribers' => ['New subscribers', 'fa-user-plus', 'purple'],
        'active_subscriptions' => ['Active subscriptions', 'fa-id-card', 'cyan'],
        'success_rate' => ['Payment success rate', 'fa-percent', 'yellow'],
        'average_ticket' => ['Average ticket', 'fa-receipt', 'orange'],
    ] as $key => [$label, $icon, $tone])
        <div class="stat-card {{ $tone }} kpi-card" data-kpi-card="{{ $key }}">
            <div class="stat-icon {{ $tone }}"><i class="fas {{ $icon }}"></i></div>
            <div class="stat-label">{{ $label }}</div>
            <div class="stat-value" data-kpi-value="{{ $key }}">{{ $formatKpi($kpis[$key]) }}</div>
            <div class="stat-change" data-kpi-change="{{ $key }}">{{ $formatChange($kpis[$key]) }}</div>
            <div class="kpi-spark" data-kpi-spark="{{ $key }}"></div>
        </div>
    @endforeach
</div>

<div class="live-strip">
    <div class="live-item"><span class="live-dot"></span><span>Today:</span><strong id="liveRevenue">{{ \App\Support\Money::formatShort($live['today_revenue']) }}</strong></div>
    <div class="live-item"><i class="fas fa-coins"></i><span>{{ $live['today_payments'] }} payments</span></div>
    <div class="live-item"><i class="fas fa-signal"></i><span>{{ $live['active_subscribers_now'] }} active now</span></div>
    <div class="live-item recent-mini"><i class="fas fa-bolt"></i><span id="liveLatest">{{ collect($live['recent'])->first()['subscriber'] ?? 'No payments yet' }}</span></div>
</div>

<div class="analytics-grid">
    <div class="panel-8">
        <div class="card chart-card">
            <div class="card-header analytics-chart-header">
                <div>
                    <div class="card-title">Revenue and payment trend</div>
                    <div class="card-subtitle" id="trendSubtitle">{{ $meta['label'] }} · current vs previous period</div>
                </div>
                <div class="chart-toolbar">
                    <div class="legend-inline"><span class="leg current"></span> This period <span class="leg prev"></span> Previous</div>
                    <div class="range-switch chart-type-switch" role="group" aria-label="Chart type">
                        <button type="button" class="range-btn active" data-chart-type="area" title="Area chart"><i class="fas fa-chart-area"></i></button>
                        <button type="button" class="range-btn" data-chart-type="line" title="Line chart"><i class="fas fa-chart-line"></i></button>
                        <button type="button" class="range-btn" data-chart-type="bar" title="Bar chart"><i class="fas fa-chart-bar"></i></button>
                    </div>
                </div>
            </div>
            <div class="chart-box chart-box-large" id="revenueChart">
                <div class="chart-loading"><span class="spinner"></span> Loading revenue trend…</div>
            </div>
        </div>
    </div>
    <div class="panel-4">
        <div class="card insights-card">
            <div class="card-header">
                <div>
                    <div class="card-title">Analytics insights</div>
                    <div class="card-subtitle">Calculated from the selected period.</div>
                </div>
            </div>
            <div class="insights-list" id="insightsList">
                @foreach ($aggregate['insights'] as $insight)
                    <div class="insight-row {{ $insight['tone'] }}">
                        <div class="insight-icon"><i class="fas {{ $insight['icon'] }}"></i></div>
                        <div>
                            <div class="insight-label">{{ $insight['label'] }}</div>
                            <div class="insight-value">{{ $insight['value'] }}</div>
                            <div class="insight-detail">{{ $insight['detail'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="panel-4">
        <div class="card chart-card">
            <div class="card-header"><div><div class="card-title">Payment status</div><div class="card-subtitle">Distribution of payment attempts.</div></div></div>
            <div class="chart-box" id="paymentStatusChart"><div class="chart-loading"><span class="spinner"></span> Loading…</div></div>
        </div>
    </div>
    <div class="panel-4">
        <div class="card chart-card">
            <div class="card-header"><div><div class="card-title">Payment channels</div><div class="card-subtitle">Share of collected revenue.</div></div></div>
            <div class="chart-box" id="methodsChart"><div class="chart-loading"><span class="spinner"></span> Loading…</div></div>
        </div>
    </div>
    <div class="panel-4">
        <div class="card chart-card">
            <div class="card-header"><div><div class="card-title">Package distribution</div><div class="card-subtitle">Active subscriptions by package.</div></div></div>
            <div class="chart-box" id="packagesChart"><div class="chart-loading"><span class="spinner"></span> Loading…</div></div>
        </div>
    </div>

    <div class="panel-8">
        <div class="card chart-card">
            <div class="card-header"><div><div class="card-title">Activity heatmap</div><div class="card-subtitle">Payment activity by day and hour.</div></div></div>
            <div class="chart-box chart-box-heatmap" id="activityHeatmap"><div class="chart-loading"><span class="spinner"></span> Loading activity…</div></div>
        </div>
    </div>
    <div class="panel-4">
        <div class="card chart-card">
            <div class="card-header"><div><div class="card-title">New subscribers</div><div class="card-subtitle">Signups per {{ $meta['grouping'] }}.</div></div></div>
            <div class="chart-box" id="signupsChart"><div class="chart-loading"><span class="spinner"></span> Loading…</div></div>
        </div>
    </div>
</div>

<div class="card detail-card">
    <div class="card-header analytics-table-header">
        <div>
            <div class="card-title">Detailed analytics</div>
            <div class="card-subtitle">Performance by package or branch for the selected filters.</div>
        </div>
        <div class="analytics-table-tools">
            <div class="range-switch" role="group" aria-label="Detail dataset">
                <button type="button" class="range-btn active" data-dataset="packages">Packages</button>
                <button type="button" class="range-btn" data-dataset="branches">Branches</button>
            </div>
            <input class="form-control" type="search" id="detailSearch" placeholder="Search analytics…" aria-label="Search detailed analytics">
            <select class="form-control" id="detailSort" aria-label="Sort detailed analytics">
                <option value="revenue:desc">Revenue high to low</option>
                <option value="revenue:asc">Revenue low to high</option>
                <option value="name:asc">Name A to Z</option>
                <option value="transactions:desc">Transactions high to low</option>
                <option value="growth:desc">Growth high to low</option>
            </select>
        </div>
    </div>
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead>
                <tr>
                    <th data-detail-heading="name">Package</th>
                    <th>Subscribers</th>
                    <th>Active</th>
                    <th>Revenue</th>
                    <th>Transactions</th>
                    <th>Share</th>
                    <th>Growth</th>
                </tr>
            </thead>
            <tbody id="detailTableBody">
                @forelse ($aggregate['tables']['packages'] as $row)
                    <tr>
                        <td>{{ $row['name'] }}</td>
                        <td>{{ number_format($row['subscribers']) }}</td>
                        <td>{{ number_format($row['active']) }}</td>
                        <td>{{ \App\Support\Money::format($row['revenue']) }}</td>
                        <td>{{ number_format($row['transactions']) }}</td>
                        <td>{{ number_format($row['share'], 1) }}%</td>
                        <td class="{{ ($row['growth'] ?? 0) < 0 ? 'text-negative' : 'text-positive' }}">{{ $row['growth'] === null ? 'New' : (($row['growth'] > 0 ? '+' : '').number_format($row['growth'], 1).'%') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="table-empty">No package activity in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="analytics-table-footer">
        <div class="card-subtitle" id="detailSummary">Showing {{ count($aggregate['tables']['packages']) }} {{ count($aggregate['tables']['packages']) === 1 ? 'package' : 'packages' }}</div>
        <div class="pagination-controls" id="detailPagination"></div>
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
                                <td><span class="badge badge-blue">{{ $payment->package?->name ?? '—' }}</span></td>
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
                <div class="expiry-row"><div class="expiry-label"><i class="fas fa-hourglass-end"></i> Today</div><span class="badge badge-yellow" data-expiring="today">{{ $aggregate['expiring']['today'] }}</span></div>
                <div class="expiry-row"><div class="expiry-label"><i class="fas fa-calendar-day"></i> Next 7 days</div><span class="badge badge-orange" data-expiring="week">{{ $aggregate['expiring']['week'] }}</span></div>
                <div class="expiry-row"><div class="expiry-label"><i class="fas fa-calendar-alt"></i> Next 30 days</div><span class="badge badge-blue" data-expiring="next30">{{ $aggregate['expiring']['next30'] }}</span></div>
            </div>
            <div class="card-header" style="padding:18px 0 0;border:0;"><div><div class="card-title" style="font-size:14px;">Network pulse</div><div class="card-subtitle">Live device health.</div></div></div>
            <div class="expiry-list">
                <div class="expiry-row"><div class="expiry-label"><i class="fas fa-ethernet"></i> Routers online</div><span class="badge badge-green">{{ $aggregate['network']['online'] }}/{{ $aggregate['network']['routers'] }}</span></div>
                <div class="expiry-row"><div class="expiry-label"><i class="fas fa-tower-broadcast"></i> Access points</div><span class="badge badge-blue">{{ $aggregate['network']['access_points_online'] }}/{{ $aggregate['network']['access_points'] }}</span></div>
                <div class="expiry-row"><div class="expiry-label"><i class="fas fa-users"></i> Active clients</div><span class="badge badge-purple">{{ number_format($aggregate['network']['active_clients']) }}</span></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.45.2/dist/apexcharts.min.js"></script>
<script>
    window.dashboardData = {!! json_encode([
        'aggregate' => $aggregate,
        'live' => $live,
        'endpoints' => [
            'analytics' => route('dashboard.analytics'),
            'export' => route('dashboard.analytics.export'),
            'live' => route('dashboard.live'),
        ],
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
</script>
<script src="{{ asset('assets/js/dashboard.js') }}?v={{ filemtime(public_path('assets/js/dashboard.js')) }}"></script>
@endpush
