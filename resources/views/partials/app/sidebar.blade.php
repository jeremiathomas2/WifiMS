@php
    $user = auth()->user();
    $initials = collect(explode(' ', $user?->name ?? 'Super Admin'))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => strtoupper(substr($part, 0, 1)))
        ->implode('');
@endphp

<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon"><i class="fas fa-wifi"></i></div>
        <div class="logo-text">
            <div class="logo-name">OnLink Net</div>
            <div class="logo-tagline">ISP Management</div>
        </div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section">
            <div class="nav-section-label">Overview</div>
            <div class="nav-item"><a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" data-tooltip="Dashboard"><span class="nav-icon"><i class="fas fa-chart-pie"></i></span><span class="nav-label">Dashboard</span></a></div>
            <div class="nav-item"><a href="{{ route('analytics.index') }}" class="nav-link {{ request()->routeIs('analytics.index') ? 'active' : '' }}" data-tooltip="Analytics"><span class="nav-icon"><i class="fas fa-chart-line"></i></span><span class="nav-label">Analytics</span></a></div>
        </div>
        <div class="nav-section">
            <div class="nav-section-label">Subscribers</div>
            <div class="nav-item {{ request()->routeIs('subscribers.*') ? 'open' : '' }}" id="ni-users">
                <button type="button" class="nav-link" onclick="toggleSubmenu('ni-users', event)" data-tooltip="Users"><span class="nav-icon"><i class="fas fa-users"></i></span><span class="nav-label">Users</span><span class="nav-badge">247</span><span class="nav-arrow"><i class="fas fa-chevron-right"></i></span></button>
                <ul class="submenu">
                    <li><a href="{{ route('subscribers.index') }}" class="submenu-item {{ request()->routeIs('subscribers.index') ? 'active' : '' }}">All Users</a></li>
                    <li><a href="{{ route('subscribers.active') }}" class="submenu-item {{ request()->routeIs('subscribers.active') ? 'active' : '' }}">Active</a></li>
                    <li><a href="{{ route('subscribers.expired') }}" class="submenu-item {{ request()->routeIs('subscribers.expired') ? 'active' : '' }}">Expired</a></li>
                    <li><button type="button" class="submenu-item" onclick="openModal('addUserModal')">Add New User</button></li>
                </ul>
            </div>
            <div class="nav-item {{ request()->routeIs('subscriptions.*') ? 'open' : '' }}" id="ni-subs">
                <button type="button" class="nav-link" onclick="toggleSubmenu('ni-subs', event)" data-tooltip="Subscriptions"><span class="nav-icon"><i class="fas fa-id-card"></i></span><span class="nav-label">Subscriptions</span><span class="nav-arrow"><i class="fas fa-chevron-right"></i></span></button>
                <ul class="submenu">
                    <li><a href="{{ route('subscriptions.index') }}" class="submenu-item {{ request()->routeIs('subscriptions.index') ? 'active' : '' }}">All Plans</a></li>
                    <li><a href="{{ route('subscriptions.packages') }}" class="submenu-item {{ request()->routeIs('subscriptions.packages') ? 'active' : '' }}">Manage Packages</a></li>
                    <li><button type="button" class="submenu-item" onclick="openModal('addPlanModal')">Create Package</button></li>
                </ul>
            </div>
        </div>
        <div class="nav-section">
            <div class="nav-section-label">Billing</div>
            <div class="nav-item"><a href="{{ route('billing.payments') }}" class="nav-link {{ request()->routeIs('billing.payments') ? 'active' : '' }}" data-tooltip="Payments"><span class="nav-icon"><i class="fas fa-money-bill-wave"></i></span><span class="nav-label">Payments</span></a></div>
            <div class="nav-item"><a href="{{ route('billing.revenue') }}" class="nav-link {{ request()->routeIs('billing.revenue') ? 'active' : '' }}" data-tooltip="Revenue"><span class="nav-icon"><i class="fas fa-hand-holding-usd"></i></span><span class="nav-label">Revenue</span></a></div>
        </div>
        <div class="nav-section">
            <div class="nav-section-label">Network</div>
            <div class="nav-item"><a href="{{ route('network.devices') }}" class="nav-link {{ request()->routeIs('network.devices') ? 'active' : '' }}" data-tooltip="MikroTik Devices"><span class="nav-icon"><i class="fas fa-router"></i></span><span class="nav-label">MikroTik Devices</span></a></div>
            <div class="nav-item {{ request()->routeIs('wireless.*') ? 'open' : '' }}" id="ni-wireless">
                <button type="button" class="nav-link" onclick="toggleSubmenu('ni-wireless', event)" data-tooltip="Wireless"><span class="nav-icon"><i class="fas fa-wifi"></i></span><span class="nav-label">Wireless</span><span class="nav-arrow"><i class="fas fa-chevron-right"></i></span></button>
                <ul class="submenu">
                    <li><a href="{{ route('wireless.access-points') }}" class="submenu-item {{ request()->routeIs('wireless.access-points') ? 'active' : '' }}">Access Points</a></li>
                    <li><a href="{{ route('wireless.ssid-management') }}" class="submenu-item {{ request()->routeIs('wireless.ssid-management') ? 'active' : '' }}">SSID Management</a></li>
                    <li><a href="{{ route('wireless.signal-monitor') }}" class="submenu-item {{ request()->routeIs('wireless.signal-monitor') ? 'active' : '' }}">Signal Monitor</a></li>
                </ul>
            </div>
        </div>
        <div class="nav-section">
            <div class="nav-section-label">Sites</div>
            <div class="nav-item"><a href="{{ route('sites.branches') }}" class="nav-link {{ request()->routeIs('sites.branches') ? 'active' : '' }}" data-tooltip="Branches"><span class="nav-icon"><i class="fas fa-building"></i></span><span class="nav-label">Branches</span></a></div>
        </div>
        <div class="nav-section">
            <div class="nav-section-label">System</div>
            <div class="nav-item"><a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.index') ? 'active' : '' }}" data-tooltip="Reports"><span class="nav-icon"><i class="fas fa-file-chart-line"></i></span><span class="nav-label">Reports</span></a></div>
            <div class="nav-item"><a href="{{ route('settings.general') }}" class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" data-tooltip="Settings"><span class="nav-icon"><i class="fas fa-cog"></i></span><span class="nav-label">Settings</span></a></div>
            <div class="nav-item">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="nav-link nav-link-button" data-tooltip="Logout"><span class="nav-icon"><i class="fas fa-sign-out-alt"></i></span><span class="nav-label">Logout</span></button>
                </form>
            </div>
        </div>
    </nav>
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="user-avatar">{{ $initials }}</div>
            <div class="user-info">
                <div class="logo-name">{{ $user?->name ?? 'Super Admin' }}</div>
                <div class="user-role">{{ $user?->email ?? 'System Administrator' }}</div>
            </div>
        </div>
    </div>
</aside>
