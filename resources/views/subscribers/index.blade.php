@extends('layouts.app')

@section('title', 'All Subscribers')
@section('breadcrumb', 'All Subscribers')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">All Subscribers</div>
        <div class="page-subtitle">Manage all registered users and their access.</div>
    </div>
    <div class="page-actions"><button type="button" class="btn btn-primary btn-sm" onclick="openModal('addUserModal')"><i class="fas fa-user-plus"></i> Add User</button></div>
</div>
<div class="stats-grid"><div class="stat-card green">
    <div class="stat-icon green"><i class="fas fa-user-check"></i></div>
    <div class="stat-label">Active Accounts</div>
    <div class="stat-value">1,108</div>
    <div class="stat-change">86% of subscribers</div>
</div><div class="stat-card yellow">
    <div class="stat-icon yellow"><i class="fas fa-clock"></i></div>
    <div class="stat-label">Expiring Today</div>
    <div class="stat-value">42</div>
    <div class="stat-change">Send reminders</div>
</div><div class="stat-card purple">
    <div class="stat-icon purple"><i class="fas fa-mobile-screen"></i></div>
    <div class="stat-label">Average Devices</div>
    <div class="stat-value">1.8</div>
    <div class="stat-change">Per account</div>
</div><div class="stat-card blue">
    <div class="stat-icon blue"><i class="fas fa-user-plus"></i></div>
    <div class="stat-label">New Signups</div>
    <div class="stat-value">18</div>
    <div class="stat-change">Since morning</div>
</div></div>
<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>User</th><th>Plan</th><th>Expiry</th><th>Branch</th><th>Status</th></tr></thead>
            <tbody><tr><td>John Mwenda</td><td>1 Day</td><td>Jun 16 09:14</td><td>Main Campus</td><td><span class="badge badge-green">Active</span></td></tr><tr><td>Amina Khalid</td><td>1 Week</td><td>Jun 22 08:45</td><td>Hostel A</td><td><span class="badge badge-green">Active</span></td></tr><tr><td>Rehema Hassan</td><td>-</td><td>Expired</td><td>Hostel B</td><td><span class="badge badge-red">Expired</span></td></tr></tbody>
        </table>
    </div>
</div>
@endsection
