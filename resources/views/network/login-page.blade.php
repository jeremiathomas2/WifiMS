@extends('layouts.app')

@section('title', 'Login Page')
@section('breadcrumb', 'Login Page')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Login Page</div>
        <div class="page-subtitle">Review the live captive portal branding and package catalogue.</div>
    </div>
    <div class="page-actions">
        <a href="{{ $settingsUrl }}" class="btn btn-secondary btn-sm"><i class="fas fa-pen"></i> Edit branding</a>
        <a href="{{ $portalUrl }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm"><i class="fas fa-arrow-up-right-from-square"></i> Open portal</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue"><i class="fas fa-store"></i></div>
        <div class="stat-label">Company</div>
        <div class="stat-value" style="font-size:20px;">{{ $company }}</div>
        <div class="stat-change">{{ $city !== '' ? $city : 'Branding from general settings' }}</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-box-open"></i></div>
        <div class="stat-label">Active Packages</div>
        <div class="stat-value">{{ number_format($packages->count()) }}</div>
        <div class="stat-change">Visible on the portal</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon purple"><i class="fas fa-link"></i></div>
        <div class="stat-label">Portal URL</div>
        <div class="stat-value" style="font-size:14px;word-break:break-all;">{{ $portalUrl }}</div>
        <div class="stat-change">Public entry point</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-icon yellow"><i class="fas fa-shield-halved"></i></div>
        <div class="stat-label">Payment Flow</div>
        <div class="stat-value" style="font-size:18px;">Secure</div>
        <div class="stat-change">Uses the configured gateway</div>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="card-header" style="padding:16px;">
        <div>
            <div class="card-title">Packages shown to subscribers</div>
            <div class="card-subtitle">Only active packages appear on the captive portal.</div>
        </div>
    </div>
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead>
                <tr>
                    <th>Package</th>
                    <th>Price</th>
                    <th>Duration</th>
                    <th>Speed Limit</th>
                    <th>Device Limit</th>
                    <th>Featured</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($packages as $package)
                    <tr>
                        <td>{{ $package->name }}</td>
                        <td>{{ \App\Support\Money::format($package->price) }}</td>
                        <td>{{ $package->duration_value }} {{ ucfirst($package->duration_unit) }}{{ $package->duration_value === 1 ? '' : 's' }}</td>
                        <td>{{ $package->speed_limit_mbps ? $package->speed_limit_mbps.' Mbps' : 'Unlimited' }}</td>
                        <td>{{ $package->device_limit }}</td>
                        <td>
                            @if ($package->is_featured)
                                <span class="badge badge-green">Featured</span>
                            @else
                                <span class="badge badge-blue">Standard</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">
                            No active packages. Add or activate a package to populate the portal.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
