@extends('layouts.app')

@section('title', 'Subscription Packages')
@section('breadcrumb', 'Packages')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Subscription Packages</div>
        <div class="page-subtitle">Configure pricing plans and access levels.</div>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('addPlanModal')"><i class="fas fa-plus"></i> Create Package</button>
    </div>
</div>

@if ($errors->has('package'))
    <div class="auth-alert auth-alert-error" style="margin-bottom:16px;">{{ $errors->first('package') }}</div>
@endif

<div class="plan-grid">
    @forelse ($packages as $package)
        <div class="plan-card {{ $package->is_featured ? 'featured' : '' }}">
            @if ($package->is_featured)<div class="plan-badge-top">Popular</div>@endif
            <div class="plan-name">{{ $package->name }}</div>
            <div class="plan-price"><span class="plan-currency">TZS</span> {{ number_format($package->price) }}</div>
            <div class="plan-duration">per {{ $package->duration_label }}</div>
            <div class="plan-features">
                <div class="plan-feature"><i class="fas fa-check-circle"></i> {{ $package->speed_limit_mbps ? number_format($package->speed_limit_mbps) . ' Mbps Speed' : 'Unlimited Speed' }}</div>
                <div class="plan-feature"><i class="fas fa-check-circle"></i> {{ $package->device_limit }} Device{{ $package->device_limit > 1 ? 's' : '' }}</div>
                @if ($package->hotspot_profile)
                    <div class="plan-feature"><i class="fas fa-check-circle"></i> Profile: {{ $package->hotspot_profile }}</div>
                @endif
                <div class="plan-feature"><i class="fas fa-users"></i> {{ number_format($package->subscriptions_count) }} subscriptions</div>
            </div>
            <div class="device-actions">
                <form method="POST" action="{{ route('subscriptions.packages.destroy', $package) }}" onsubmit="return confirm('Delete {{ $package->name }}?');" style="flex:1;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm w-full"><i class="fas fa-trash"></i> Delete</button>
                </form>
            </div>
        </div>
    @empty
        <div class="card" style="grid-column:1/-1;text-align:center;color:var(--text-muted);">
            No packages yet. Create your first plan above.
        </div>
    @endforelse
</div>
@endsection
