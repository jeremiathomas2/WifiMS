@extends('layouts.app')

@section('title', 'Hotspot Servers')
@section('breadcrumb', 'Hotspot Servers')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Hotspot Servers</div>
        <div class="page-subtitle">Configure hotspots, captive portals, and access boundaries.</div>
    </div>
    
</div>
<div class="stats-grid"><div class="stat-card blue">
    <div class="stat-icon blue"><i class="fas fa-circle-check"></i></div>
    <div class="stat-label">Status</div>
    <div class="stat-value">Healthy</div>
    <div class="stat-change">Operational</div>
</div><div class="stat-card green">
    <div class="stat-icon green"><i class="fas fa-database"></i></div>
    <div class="stat-label">Records</div>
    <div class="stat-value">128</div>
    <div class="stat-change">Current scope</div>
</div><div class="stat-card yellow">
    <div class="stat-icon yellow"><i class="fas fa-triangle-exclamation"></i></div>
    <div class="stat-label">Alerts</div>
    <div class="stat-value">3</div>
    <div class="stat-change">Needs attention</div>
</div><div class="stat-card purple">
    <div class="stat-icon purple"><i class="fas fa-rotate"></i></div>
    <div class="stat-label">Last Sync</div>
    <div class="stat-value">09:14</div>
    <div class="stat-change">Recent update</div>
</div></div>
<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>Item</th><th>Owner</th><th>Updated</th><th>Status</th></tr></thead>
            <tbody><tr><td>Primary queue</td><td>NOC Team</td><td>09:14</td><td><span class="badge badge-green">Good</span></td></tr><tr><td>Fallback policy</td><td>Ops Team</td><td>08:42</td><td><span class="badge badge-blue">Review</span></td></tr><tr><td>Automation hook</td><td>System</td><td>07:55</td><td><span class="badge badge-yellow">Pending</span></td></tr></tbody>
        </table>
    </div>
</div>
@endsection
