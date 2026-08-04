@extends('layouts.app')

@section('title', 'Dashboard')
@section('breadcrumb', 'Dashboard')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Dashboard</div>
        <div class="page-subtitle">Welcome back, Super Admin - here's what is happening today.</div>
    </div>
    <div class="page-actions"><button type="button" class="btn btn-secondary btn-sm"><i class="fas fa-download"></i> Export</button><button type="button" class="btn btn-primary btn-sm" onclick="openModal('addUserModal')"><i class="fas fa-plus"></i> New User</button></div>
</div>
<div class="stats-grid"><div class="stat-card blue">
    <div class="stat-icon blue"><i class="fas fa-users"></i></div>
    <div class="stat-label">Total Subscribers</div>
    <div class="stat-value">1,284</div>
    <div class="stat-change">12.4% from last month</div>
</div><div class="stat-card green">
    <div class="stat-icon green"><i class="fas fa-wifi"></i></div>
    <div class="stat-label">Active Sessions</div>
    <div class="stat-value">347</div>
    <div class="stat-change">8.1% today</div>
</div><div class="stat-card yellow">
    <div class="stat-icon yellow"><i class="fas fa-money-bill-wave"></i></div>
    <div class="stat-label">Revenue This Month</div>
    <div class="stat-value">TZS 2.4M</div>
    <div class="stat-change">18.7% vs last month</div>
</div><div class="stat-card purple">
    <div class="stat-icon purple"><i class="fas fa-router"></i></div>
    <div class="stat-label">MikroTik Devices</div>
    <div class="stat-value">10</div>
    <div class="stat-change">All systems operational</div>
</div></div>
<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>User</th><th>Amount</th><th>Package</th><th>Status</th></tr></thead>
            <tbody><tr><td>John Mwenda</td><td>TZS 2,000</td><td><span class="badge badge-blue">1 Day</span></td><td><span class="badge badge-green">Success</span></td></tr><tr><td>Amina Khalid</td><td>TZS 8,000</td><td><span class="badge badge-purple">1 Week</span></td><td><span class="badge badge-green">Success</span></td></tr><tr><td>Peter Baraka</td><td>TZS 500</td><td><span class="badge badge-gray">1 Hour</span></td><td><span class="badge badge-yellow">Pending</span></td></tr></tbody>
        </table>
    </div>
</div>
@endsection
