@extends('layouts.app')

@section('title', 'Subscription Overview')
@section('breadcrumb', 'Subscription Overview')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Subscription Overview</div>
        <div class="page-subtitle">Track package performance and renewal distribution.</div>
    </div>
    
</div>
<div class="stats-grid"><div class="stat-card blue">
    <div class="stat-icon blue"><i class="fas fa-layer-group"></i></div>
    <div class="stat-label">Active Packages</div>
    <div class="stat-value">4</div>
    <div class="stat-change">Current catalog</div>
</div><div class="stat-card green">
    <div class="stat-icon green"><i class="fas fa-sun"></i></div>
    <div class="stat-label">Daily Users</div>
    <div class="stat-value">426</div>
    <div class="stat-change">Most popular</div>
</div><div class="stat-card purple">
    <div class="stat-icon purple"><i class="fas fa-calendar-week"></i></div>
    <div class="stat-label">Weekly Users</div>
    <div class="stat-value">318</div>
    <div class="stat-change">Stable uptake</div>
</div><div class="stat-card yellow">
    <div class="stat-icon yellow"><i class="fas fa-calendar-days"></i></div>
    <div class="stat-label">Monthly Users</div>
    <div class="stat-value">164</div>
    <div class="stat-change">High retention</div>
</div></div>
<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>Package</th><th>Subscribers</th><th>Avg Revenue</th><th>Renewal Rate</th></tr></thead>
            <tbody><tr><td>Daily Plan</td><td>426</td><td>TZS 852K</td><td><span class="badge badge-green">78%</span></td></tr><tr><td>Weekly Plan</td><td>318</td><td>TZS 2.5M</td><td><span class="badge badge-blue">71%</span></td></tr><tr><td>Monthly Plan</td><td>164</td><td>TZS 3.2M</td><td><span class="badge badge-purple">81%</span></td></tr></tbody>
        </table>
    </div>
</div>
@endsection
