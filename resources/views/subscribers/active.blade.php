@extends('layouts.app')

@section('title', 'Active Subscribers')
@section('breadcrumb', 'Active Subscribers')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Active Subscribers</div>
        <div class="page-subtitle">Monitor currently valid plans and connected devices.</div>
    </div>
    
</div>
<div class="stats-grid"><div class="stat-card green">
    <div class="stat-icon green"><i class="fas fa-user-check"></i></div>
    <div class="stat-label">Active Accounts</div>
    <div class="stat-value">1,108</div>
    <div class="stat-change">Valid today</div>
</div><div class="stat-card blue">
    <div class="stat-icon blue"><i class="fas fa-broadcast-tower"></i></div>
    <div class="stat-label">Connected Now</div>
    <div class="stat-value">347</div>
    <div class="stat-change">Live sessions</div>
</div><div class="stat-card purple">
    <div class="stat-icon purple"><i class="fas fa-mobile-screen"></i></div>
    <div class="stat-label">Average Devices</div>
    <div class="stat-value">1.8</div>
    <div class="stat-change">Per account</div>
</div><div class="stat-card yellow">
    <div class="stat-icon yellow"><i class="fas fa-clock"></i></div>
    <div class="stat-label">Expiring Today</div>
    <div class="stat-value">42</div>
    <div class="stat-change">Near renewal</div>
</div></div>
<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>User</th><th>Branch</th><th>Plan</th><th>Devices</th><th>Status</th></tr></thead>
            <tbody><tr><td>John Mwenda</td><td>Main Campus</td><td>1 Day</td><td>2 / 3</td><td><span class="badge badge-green">Connected</span></td></tr><tr><td>Amina Khalid</td><td>Hostel A</td><td>1 Week</td><td>1 / 3</td><td><span class="badge badge-green">Connected</span></td></tr><tr><td>Grace Nkosi</td><td>Main Campus</td><td>1 Month</td><td>3 / 5</td><td><span class="badge badge-blue">Valid</span></td></tr></tbody>
        </table>
    </div>
</div>
@endsection
