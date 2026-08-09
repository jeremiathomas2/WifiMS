@extends('layouts.app')

@section('title', 'Reports')
@section('breadcrumb', 'Reports')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Reports</div>
        <div class="page-subtitle">Revenue, usage statistics, and operational exports.</div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Revenue Report</div>
                <div class="card-subtitle">Download payment transactions as CSV.</div>
            </div>
        </div>
        <form method="GET" action="{{ route('reports.revenue.csv') }}" class="grid-2">
            <div>
                <label class="form-label">From</label>
                <input class="form-control" type="date" name="from" value="{{ now()->startOfMonth()->toDateString() }}">
            </div>
            <div>
                <label class="form-label">To</label>
                <input class="form-control" type="date" name="to" value="{{ now()->toDateString() }}">
            </div>
            <button type="submit" class="btn btn-primary" style="grid-column:1/-1;"><i class="fas fa-file-csv"></i> Export Revenue CSV</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Subscriptions Report</div>
                <div class="card-subtitle">Download subscription history as CSV.</div>
            </div>
        </div>
        <form method="GET" action="{{ route('reports.subscriptions.csv') }}" class="grid-2">
            <div>
                <label class="form-label">From</label>
                <input class="form-control" type="date" name="from" value="{{ now()->startOfMonth()->toDateString() }}">
            </div>
            <div>
                <label class="form-label">To</label>
                <input class="form-control" type="date" name="to" value="{{ now()->toDateString() }}">
            </div>
            <button type="submit" class="btn btn-primary" style="grid-column:1/-1;"><i class="fas fa-file-csv"></i> Export Subscriptions CSV</button>
        </form>
    </div>
</div>
@endsection
