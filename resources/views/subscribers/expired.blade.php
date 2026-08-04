@extends('layouts.app')

@section('title', 'Expired Subscribers')
@section('breadcrumb', 'Expired Subscribers')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Expired Subscribers</div>
        <div class="page-subtitle">Review renewals, churn risk, and reactivation queue.</div>
    </div>
    
</div>
<div class="stats-grid"><div class="stat-card yellow">
    <div class="stat-icon yellow"><i class="fas fa-calendar-xmark"></i></div>
    <div class="stat-label">Expired Today</div>
    <div class="stat-value">18</div>
    <div class="stat-change">Newly expired</div>
</div><div class="stat-card blue">
    <div class="stat-icon blue"><i class="fas fa-comments"></i></div>
    <div class="stat-label">Under Follow-up</div>
    <div class="stat-value">12</div>
    <div class="stat-change">Waiting response</div>
</div><div class="stat-card green">
    <div class="stat-icon green"><i class="fas fa-rotate-left"></i></div>
    <div class="stat-label">Recovered</div>
    <div class="stat-value">9</div>
    <div class="stat-change">Renewed today</div>
</div><div class="stat-card purple">
    <div class="stat-icon purple"><i class="fas fa-wallet"></i></div>
    <div class="stat-label">Value at Risk</div>
    <div class="stat-value">TZS 31K</div>
    <div class="stat-change">Potential renewals</div>
</div></div>
<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>User</th><th>Expired</th><th>Branch</th><th>Last Plan</th><th>Action</th></tr></thead>
            <tbody><tr><td>Rehema Hassan</td><td>Today 07:20</td><td>Hostel B</td><td>1 Hour</td><td><button class="btn btn-primary btn-sm">Renew</button></td></tr><tr><td>Issa Malima</td><td>Yesterday 22:30</td><td>Main Campus</td><td>1 Day</td><td><button class="btn btn-secondary btn-sm">Send SMS</button></td></tr><tr><td>Fatma Yusuf</td><td>Yesterday 11:05</td><td>Hostel A</td><td>1 Week</td><td><button class="btn btn-primary btn-sm">Renew</button></td></tr></tbody>
        </table>
    </div>
</div>
@endsection
