<aside class="sidebar" id="sidebar">
    {{-- Restore collapsed state before the rest of the page renders so navigation does not flash/reset the menu. --}}
    <script>
        (function () {
            try {
                if (localStorage.getItem('wifi-manage-sidebar-collapsed') === '1') {
                    document.getElementById('sidebar').classList.add('collapsed');
                }
            } catch (error) {}
        }());
    </script>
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
            <div class="nav-item"><a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" data-tooltip="Dashboard"><span class="nav-icon"><i class="fas fa-gauge-high"></i></span><span class="nav-label">Dashboard</span></a></div>
            <div class="nav-item"><a href="{{ route('analytics.index') }}" class="nav-link {{ request()->routeIs('analytics.index') ? 'active' : '' }}" data-tooltip="Analytics"><span class="nav-icon"><i class="fas fa-chart-line"></i></span><span class="nav-label">Analytics</span></a></div>
        </div>
        <div class="nav-section">
            <div class="nav-section-label">Subscribers</div>
            <div class="nav-item has-submenu {{ request()->routeIs('subscribers.*') ? 'open' : '' }}" id="ni-users">
                <button type="button" class="nav-link {{ request()->routeIs('subscribers.*') ? 'active' : '' }}" onclick="toggleSubmenu('ni-users', event)" data-tooltip="Users"><span class="nav-icon"><i class="fas fa-users"></i></span><span class="nav-label">Users</span><span class="nav-badge">{{ number_format($sidebarSubscriberCount) }}</span><span class="nav-arrow"><i class="fas fa-chevron-right"></i></span></button>
                <ul class="submenu">
                    <li><a href="{{ route('subscribers.index') }}" class="submenu-item {{ request()->routeIs('subscribers.index') ? 'active' : '' }}"><i class="fas fa-list submenu-icon"></i><span>All Users</span></a></li>
                    <li><a href="{{ route('subscribers.active') }}" class="submenu-item {{ request()->routeIs('subscribers.active') ? 'active' : '' }}"><i class="fas fa-user-check submenu-icon"></i><span>Active</span></a></li>
                    <li><a href="{{ route('subscribers.expired') }}" class="submenu-item {{ request()->routeIs('subscribers.expired') ? 'active' : '' }}"><i class="fas fa-user-clock submenu-icon"></i><span>Expired</span></a></li>
                    <li><button type="button" class="submenu-item" onclick="openModal('addUserModal')"><i class="fas fa-user-plus submenu-icon"></i><span>Add New User</span></button></li>
                </ul>
            </div>
            <div class="nav-item has-submenu {{ request()->routeIs('subscriptions.*') ? 'open' : '' }}" id="ni-subs">
                <button type="button" class="nav-link {{ request()->routeIs('subscriptions.*') ? 'active' : '' }}" onclick="toggleSubmenu('ni-subs', event)" data-tooltip="Subscriptions"><span class="nav-icon"><i class="fas fa-id-card"></i></span><span class="nav-label">Subscriptions</span><span class="nav-arrow"><i class="fas fa-chevron-right"></i></span></button>
                <ul class="submenu">
                    <li><a href="{{ route('subscriptions.index') }}" class="submenu-item {{ request()->routeIs('subscriptions.index') ? 'active' : '' }}"><i class="fas fa-list submenu-icon"></i><span>All Plans</span></a></li>
                    <li><a href="{{ route('subscriptions.packages') }}" class="submenu-item {{ request()->routeIs('subscriptions.packages') ? 'active' : '' }}"><i class="fas fa-boxes-stacked submenu-icon"></i><span>Manage Packages</span></a></li>
                    <li><button type="button" class="submenu-item" onclick="openModal('addPlanModal')"><i class="fas fa-plus submenu-icon"></i><span>Create Package</span></button></li>
                </ul>
            </div>
        </div>
        <div class="nav-section">
            <div class="nav-section-label">Billing</div>
            <div class="nav-item"><a href="{{ route('billing.payments') }}" class="nav-link {{ request()->routeIs('billing.payments') ? 'active' : '' }}" data-tooltip="Payments"><span class="nav-icon"><i class="fas fa-money-bill-wave"></i></span><span class="nav-label">Payments</span></a></div>
            <div class="nav-item"><a href="{{ route('billing.revenue') }}" class="nav-link {{ request()->routeIs('billing.revenue') ? 'active' : '' }}" data-tooltip="Revenue"><span class="nav-icon"><i class="fas fa-sack-dollar"></i></span><span class="nav-label">Revenue</span></a></div>
            <div class="nav-item"><a href="{{ route('billing.refunds') }}" class="nav-link {{ request()->routeIs('billing.refunds') ? 'active' : '' }}" data-tooltip="Refunds"><span class="nav-icon"><i class="fas fa-money-bill-transfer"></i></span><span class="nav-label">Refunds</span></a></div>
        </div>
        <div class="nav-section">
            <div class="nav-section-label">Sites</div>
            <div class="nav-item"><a href="{{ route('sites.branches') }}" class="nav-link {{ request()->routeIs('sites.branches') ? 'active' : '' }}" data-tooltip="Branches"><span class="nav-icon"><i class="fas fa-building"></i></span><span class="nav-label">Branches</span></a></div>
        </div>
        <div class="nav-section">
            <div class="nav-section-label">Network</div>
            <div class="nav-item"><a href="{{ route('network.devices') }}" class="nav-link {{ request()->routeIs('network.devices') ? 'active' : '' }}" data-tooltip="Devices"><span class="nav-icon"><i class="fas fa-ethernet"></i></span><span class="nav-label">Devices</span></a></div>
            <div class="nav-item"><a href="{{ route('network.interfaces') }}" class="nav-link {{ request()->routeIs('network.interfaces') ? 'active' : '' }}" data-tooltip="Interfaces"><span class="nav-icon"><i class="fas fa-network-wired"></i></span><span class="nav-label">Interfaces</span></a></div>
            <div class="nav-item"><a href="{{ route('network.dhcp') }}" class="nav-link {{ request()->routeIs('network.dhcp') ? 'active' : '' }}" data-tooltip="DHCP"><span class="nav-icon"><i class="fas fa-server"></i></span><span class="nav-label">DHCP Leases</span></a></div>
            <div class="nav-item"><a href="{{ route('network.hotspot-servers') }}" class="nav-link {{ request()->routeIs('network.hotspot-servers') ? 'active' : '' }}" data-tooltip="Hotspot Servers"><span class="nav-icon"><i class="fas fa-tower-broadcast"></i></span><span class="nav-label">Hotspot Servers</span></a></div>
            <div class="nav-item"><a href="{{ route('network.hotspot-profiles') }}" class="nav-link {{ request()->routeIs('network.hotspot-profiles') ? 'active' : '' }}" data-tooltip="Hotspot Profiles"><span class="nav-icon"><i class="fas fa-layer-group"></i></span><span class="nav-label">Hotspot Profiles</span></a></div>
            <div class="nav-item has-submenu {{ request()->routeIs('wireless.*') ? 'open' : '' }}" id="ni-wireless">
                <button type="button" class="nav-link {{ request()->routeIs('wireless.*') ? 'active' : '' }}" onclick="toggleSubmenu('ni-wireless', event)" data-tooltip="Wireless"><span class="nav-icon"><i class="fas fa-wifi"></i></span><span class="nav-label">Wireless</span><span class="nav-arrow"><i class="fas fa-chevron-right"></i></span></button>
                <ul class="submenu">
                    <li><a href="{{ route('wireless.signal-monitor') }}" class="submenu-item {{ request()->routeIs('wireless.signal-monitor') ? 'active' : '' }}"><i class="fas fa-signal submenu-icon"></i><span>Signal Monitor</span></a></li>
                </ul>
            </div>
        </div>
        <div class="nav-section">
            <div class="nav-section-label">System</div>
            <div class="nav-item"><a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.index') ? 'active' : '' }}" data-tooltip="Reports"><span class="nav-icon"><i class="fas fa-file-lines"></i></span><span class="nav-label">Reports</span></a></div>
            <div class="nav-item"><a href="{{ route('portal.index') }}" target="_blank" rel="noopener" class="nav-link" data-tooltip="Customer Portal"><span class="nav-icon"><i class="fas fa-globe"></i></span><span class="nav-label">Customer Portal</span></a></div>
            <div class="nav-item has-submenu {{ request()->routeIs('settings.*') ? 'open' : '' }}" id="ni-settings">
                <button type="button" class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" onclick="toggleSubmenu('ni-settings', event)" data-tooltip="Settings"><span class="nav-icon"><i class="fas fa-gear"></i></span><span class="nav-label">Settings</span><span class="nav-arrow"><i class="fas fa-chevron-right"></i></span></button>
                <ul class="submenu">
                    <li><a href="{{ route('settings.general') }}" class="submenu-item {{ request()->routeIs('settings.general') ? 'active' : '' }}"><i class="fas fa-sliders submenu-icon"></i><span>General</span></a></li>
                    <li><a href="{{ route('settings.integrations') }}" class="submenu-item {{ request()->routeIs('settings.integrations') ? 'active' : '' }}"><i class="fas fa-plug submenu-icon"></i><span>Integrations</span></a></li>
                    <li><a href="{{ route('settings.sms-gateway') }}" class="submenu-item {{ request()->routeIs('settings.sms-gateway') ? 'active' : '' }}"><i class="fas fa-comment-sms submenu-icon"></i><span>SMS Gateway</span></a></li>
                    <li><a href="{{ route('settings.email-notifications') }}" class="submenu-item {{ request()->routeIs('settings.email-notifications') ? 'active' : '' }}"><i class="fas fa-envelope submenu-icon"></i><span>Email Notifications</span></a></li>
                    <li><a href="{{ route('settings.notifications') }}" class="submenu-item {{ request()->routeIs('settings.notifications') ? 'active' : '' }}"><i class="fas fa-bell submenu-icon"></i><span>Notification Preferences</span></a></li>
                    <li><a href="{{ route('settings.backup-restore') }}" class="submenu-item {{ request()->routeIs('settings.backup-restore') ? 'active' : '' }}"><i class="fas fa-database submenu-icon"></i><span>Backup & Restore</span></a></li>
                    <li><a href="{{ route('settings.password') }}" class="submenu-item {{ request()->routeIs('settings.password') ? 'active' : '' }}"><i class="fas fa-key submenu-icon"></i><span>Change Password</span></a></li>
                </ul>
            </div>
        </div>
    </nav>
</aside>
