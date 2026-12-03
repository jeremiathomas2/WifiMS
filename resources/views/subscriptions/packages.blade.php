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
        <div class="view-switch" role="group" aria-label="Package view">
            <button type="button" class="view-switch-btn active" data-view="card" onclick="setPackagesView('card')" title="Card view" aria-label="Card view"><i class="fas fa-th-large"></i></button>
            <button type="button" class="view-switch-btn" data-view="list" onclick="setPackagesView('list')" title="List view" aria-label="List view"><i class="fas fa-list-ul"></i></button>
        </div>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('addPlanModal')"><i class="fas fa-plus"></i> Create Package</button>
    </div>
</div>

@if ($errors->has('package'))
    <div class="auth-alert auth-alert-error" style="margin-bottom:16px;">{{ $errors->first('package') }}</div>
@endif

<div class="plan-grid" id="packagesGrid">
    @forelse ($packages as $package)
        <div class="plan-card {{ $package->is_featured ? 'featured' : '' }}">
            @if ($package->is_featured)<div class="plan-badge-top">Popular</div>@endif
            <div class="plan-top">
                <span class="plan-name">{{ $package->name }}</span>
                <span class="badge {{ $package->is_active ? 'badge-green' : 'badge-gray' }}"><i class="fas {{ $package->is_active ? 'fa-globe' : 'fa-eye-slash' }}"></i> {{ $package->is_active ? 'On Portal' : 'Hidden' }}</span>
            </div>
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
                <button type="button" class="btn btn-secondary btn-sm w-full"
                        onclick="openEditPackageModal(this)"
                        data-id="{{ $package->id }}"
                        data-url="{{ route('subscriptions.packages.update', $package) }}"
                        data-name="{{ $package->name }}"
                        data-price="{{ $package->price }}"
                        data-duration-value="{{ $package->duration_value }}"
                        data-duration-unit="{{ $package->duration_unit }}"
                        data-speed="{{ $package->speed_limit_mbps }}"
                        data-device-limit="{{ $package->device_limit }}"
                        data-profile="{{ $package->hotspot_profile }}"
                        data-description="{{ $package->description }}"
                        data-active="{{ $package->is_active ? '1' : '' }}"
                        data-featured="{{ $package->is_featured ? '1' : '' }}">
                    <i class="fas fa-pen"></i> Edit
                </button>
                <form method="POST" action="{{ route('subscriptions.packages.toggle', $package) }}" style="flex:1;">
                    @csrf
                    <button type="submit" class="btn btn-sm w-full {{ $package->is_active ? 'btn-danger' : 'btn-primary' }}" title="{{ $package->is_active ? 'Hide from customer portal' : 'Show on customer portal' }}">
                        <i class="fas {{ $package->is_active ? 'fa-eye-slash' : 'fa-eye' }}"></i> {{ $package->is_active ? 'Hide' : 'Show' }}
                    </button>
                </form>
                <form method="POST" action="{{ route('subscriptions.packages.destroy', $package) }}" data-confirm="Delete {{ $package->name }}?" data-confirm-title="Delete package" data-confirm-ok="Delete" data-confirm-danger style="flex:1;">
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

<div class="packages-list" id="packagesListView" hidden>
    <div class="list-toolbar">
        <div class="list-search">
            <i class="fas fa-search"></i>
            <input type="text" id="packageTableSearch" class="form-control" placeholder="Search name, speed, profile..." aria-label="Search packages">
        </div>
        <select id="packageStatusFilter" class="form-control list-filter" aria-label="Filter packages by status">
            <option value="all">All statuses</option>
            <option value="active">On Portal</option>
            <option value="hidden">Hidden</option>
            <option value="featured">Featured</option>
        </select>
        <span class="list-count" id="packageTableCount"></span>
    </div>

    <div class="table-wrapper plan-table-wrap">
        <table class="plan-table">
            <thead>
                <tr>
                    <th class="sortable" data-sort="name">Package <i class="fas fa-sort"></i></th>
                    <th class="sortable" data-sort="price">Price <i class="fas fa-sort"></i></th>
                    <th class="sortable" data-sort="duration">Duration <i class="fas fa-sort"></i></th>
                    <th class="sortable" data-sort="speed">Speed <i class="fas fa-sort"></i></th>
                    <th class="sortable" data-sort="devices">Devices <i class="fas fa-sort"></i></th>
                    <th class="sortable" data-sort="subs">Subscriptions <i class="fas fa-sort"></i></th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($packages as $package)
                @php
                    $durDays = $package->duration_value * match ($package->duration_unit) {
                        'hour' => 1 / 24,
                        'week' => 7,
                        'month' => 30,
                        default => 1,
                    };
                    $speedVal = $package->speed_limit_mbps ?: 9999;
                    $speedLabel = $package->speed_limit_mbps ? number_format($package->speed_limit_mbps) . ' Mbps' : 'Unlimited';
                @endphp
                <tr class="{{ $package->is_featured ? 'featured-row' : '' }}"
                    data-status="{{ $package->is_active ? 'active' : 'hidden' }}"
                    data-featured="{{ $package->is_featured ? '1' : '0' }}"
                    data-search="{{ strtolower($package->name . ' ' . ($package->hotspot_profile ?? '') . ' ' . ($package->description ?? '') . ' ' . $speedLabel . ' ' . $package->duration_label) }}">
                    <td data-val="{{ strtolower($package->name) }}">
                        <div class="plan-cell-name">
                            <div class="plan-name">{{ $package->name }}
                                @if ($package->is_featured)<i class="fas fa-star plan-star" title="Featured package"></i>@endif
                            </div>
                            <div class="plan-cell-meta">{{ $package->hotspot_profile ? 'Profile: ' . $package->hotspot_profile : 'Default profile' }}</div>
                        </div>
                    </td>
                    <td class="price-cell" data-val="{{ $package->price }}">TZS {{ number_format($package->price) }}</td>
                    <td data-val="{{ $durDays }}">{{ $package->duration_label }}</td>
                    <td data-val="{{ $speedVal }}">{{ $speedLabel }}</td>
                    <td data-val="{{ $package->device_limit }}">{{ $package->device_limit }}</td>
                    <td data-val="{{ $package->subscriptions_count }}">{{ number_format($package->subscriptions_count) }}</td>
                    <td>
                        <span class="badge {{ $package->is_active ? 'badge-green' : 'badge-gray' }}">
                            <i class="fas {{ $package->is_active ? 'fa-globe' : 'fa-eye-slash' }}"></i>
                            {{ $package->is_active ? 'On Portal' : 'Hidden' }}
                        </span>
                    </td>
                    <td>
                        <x-table-actions :label="'Actions for '.$package->name">
                            <button type="button" class="btn btn-secondary btn-sm"
                                    onclick="openEditPackageModal(this)"
                                    data-id="{{ $package->id }}"
                                    data-url="{{ route('subscriptions.packages.update', $package) }}"
                                    data-name="{{ $package->name }}"
                                    data-price="{{ $package->price }}"
                                    data-duration-value="{{ $package->duration_value }}"
                                    data-duration-unit="{{ $package->duration_unit }}"
                                    data-speed="{{ $package->speed_limit_mbps }}"
                                    data-device-limit="{{ $package->device_limit }}"
                                    data-profile="{{ $package->hotspot_profile }}"
                                    data-description="{{ $package->description }}"
                                    data-active="{{ $package->is_active ? '1' : '' }}"
                                    data-featured="{{ $package->is_featured ? '1' : '' }}">
                                <i class="fas fa-pen"></i> Edit package
                            </button>
                            <form method="POST" action="{{ route('subscriptions.packages.toggle', $package) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $package->is_active ? 'btn-secondary' : 'btn-primary' }}">
                                    <i class="fas {{ $package->is_active ? 'fa-eye-slash' : 'fa-eye' }}"></i> {{ $package->is_active ? 'Hide from portal' : 'Show on portal' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('subscriptions.packages.destroy', $package) }}" data-confirm="Delete {{ $package->name }}?" data-confirm-title="Delete package" data-confirm-ok="Delete" data-confirm-danger>
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i> Delete package</button>
                            </form>
                        </x-table-actions>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align:center;color:var(--text-muted);padding:32px 16px;">
                        No packages yet. Create your first plan above.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="list-empty" id="packageTableEmpty" hidden>
        <i class="fas fa-filter"></i> No packages match your current filters.
    </div>
</div>
@endsection
