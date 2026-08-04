@extends('layouts.app')

@section('title', 'Analytics')
@section('breadcrumb', 'Analytics')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Analytics</div>
        <div class="page-subtitle">Deep insights into network and subscription performance.</div>
    </div>
    
</div>
<div class="stats-grid"><div class="stat-card blue">
    <div class="stat-icon blue"><i class="fas fa-clock"></i></div>
    <div class="stat-label">Avg Session Duration</div>
    <div class="stat-value">3.4h</div>
    <div class="stat-change">5% this week</div>
</div><div class="stat-card green">
    <div class="stat-icon green"><i class="fas fa-redo"></i></div>
    <div class="stat-label">Renewal Rate</div>
    <div class="stat-value">74%</div>
    <div class="stat-change">2.1% vs last month</div>
</div><div class="stat-card yellow">
    <div class="stat-icon yellow"><i class="fas fa-tachometer-alt"></i></div>
    <div class="stat-label">Avg Bandwidth</div>
    <div class="stat-value">6.2 Mbps</div>
    <div class="stat-change">Within target</div>
</div><div class="stat-card purple">
    <div class="stat-icon purple"><i class="fas fa-user-plus"></i></div>
    <div class="stat-label">New Users / Day</div>
    <div class="stat-value">18</div>
    <div class="stat-change">3 more than avg</div>
</div></div>
<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>Metric</th><th>Today</th><th>Trend</th><th>Note</th></tr></thead>
            <tbody><tr><td>Peak hour users</td><td>412</td><td><span class="badge badge-green">Up</span></td><td>19:00 - 22:00</td></tr><tr><td>Renewals</td><td>96</td><td><span class="badge badge-blue">Stable</span></td><td>Daily users convert best</td></tr><tr><td>Failures</td><td>4</td><td><span class="badge badge-yellow">Watch</span></td><td>Mostly payment retries</td></tr></tbody>
        </table>
    </div>
</div>
@endsection
