@extends('layouts.app')

@section('title', 'Payment Transactions')
@section('breadcrumb', 'Payment Transactions')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Payment Transactions</div>
        <div class="page-subtitle">All mobile money and voucher payments.</div>
    </div>
    
</div>
<div class="stats-grid"><div class="stat-card green">
    <div class="stat-icon green"><i class="fas fa-sack-dollar"></i></div>
    <div class="stat-label">Today's Revenue</div>
    <div class="stat-value">TZS 124K</div>
    <div class="stat-change">62 transactions</div>
</div><div class="stat-card blue">
    <div class="stat-icon blue"><i class="fas fa-receipt"></i></div>
    <div class="stat-label">Transactions Today</div>
    <div class="stat-value">62</div>
    <div class="stat-change">Live</div>
</div><div class="stat-card yellow">
    <div class="stat-icon yellow"><i class="fas fa-hourglass-half"></i></div>
    <div class="stat-label">Pending</div>
    <div class="stat-value">3</div>
    <div class="stat-change">Awaiting callback</div>
</div><div class="stat-card purple">
    <div class="stat-icon purple"><i class="fas fa-circle-xmark"></i></div>
    <div class="stat-label">Failed</div>
    <div class="stat-value">1</div>
    <div class="stat-change">Retry queued</div>
</div></div>
<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>Tx ID</th><th>User</th><th>Amount</th><th>Method</th><th>Status</th></tr></thead>
            <tbody><tr><td>TXN-2026-08741</td><td>John Mwenda</td><td>TZS 2,000</td><td>M-Pesa</td><td><span class="badge badge-green">Success</span></td></tr><tr><td>TXN-2026-08740</td><td>Amina Khalid</td><td>TZS 8,000</td><td>Airtel</td><td><span class="badge badge-green">Success</span></td></tr><tr><td>TXN-2026-08739</td><td>Peter Baraka</td><td>TZS 500</td><td>Tigo Pesa</td><td><span class="badge badge-yellow">Pending</span></td></tr></tbody>
        </table>
    </div>
</div>
@endsection
