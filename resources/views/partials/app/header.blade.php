@php
    $title = trim($__env->yieldContent('title', 'Dashboard'));
    $breadcrumb = trim($__env->yieldContent('breadcrumb', $title));
    $isRoot = $breadcrumb === 'Dashboard';
    $user = auth()->user();
    $unreadNotifications = $user?->unreadNotifications()->count() ?? 0;
    $initials = collect(explode(' ', $user?->name ?? 'Super Admin'))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => strtoupper(substr($part, 0, 1)))
        ->implode('');
@endphp
<header class="header">
    <button type="button" class="header-toggle" onclick="toggleSidebar()"><i class="fas fa-bars" id="sidebarIcon"></i></button>
    <div class="header-breadcrumb" id="pageBreadcrumb"><span>Dashboard</span><span style="{{ $isRoot ? 'display:none' : '' }}"><i class="fas fa-chevron-right"></i></span><span class="current">{{ $isRoot ? '' : $breadcrumb }}</span></div>
    <div class="header-search"><i class="fas fa-search"></i><input type="text" placeholder="Search users, devices, transactions..."></div>
    <div class="header-actions">
        <button type="button" class="h-btn" data-notification-toggle onclick="toggleNotifications()" aria-label="Open notifications" aria-expanded="false">
            <i class="fas fa-bell"></i>
            <span class="h-btn-badge" id="notifBadge" @if ($unreadNotifications < 1) hidden @endif>{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>
        </button>
        <button type="button" class="h-btn" onclick="openSettings()"><i class="fas fa-palette"></i></button>
        <button type="button" class="theme-toggle" data-theme-toggle onclick="toggleTheme()"><span class="theme-toggle-icon moon"><i class="fas fa-moon"></i></span><span class="theme-toggle-icon sun"><i class="fas fa-sun"></i></span></button>
        <div class="dropdown" id="userDropdown">
            <button type="button" class="user-avatar" onclick="toggleDropdown('userDropdown')">{{ $initials }}</button>
            <div class="dropdown-menu">
                <a href="{{ route('settings.general') }}" class="dropdown-item"><i class="fas fa-user"></i> Profile</a>
                <a href="{{ route('settings.notifications') }}" class="dropdown-item"><i class="fas fa-bell"></i> Notification Preferences</a>
                <a href="{{ route('settings.password') }}" class="dropdown-item"><i class="fas fa-key"></i> Change Password</a>
                <div class="dropdown-divider"></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="dropdown-item dropdown-item-button"><i class="fas fa-sign-out-alt"></i> Logout</button>
                </form>
            </div>
        </div>
    </div>
</header>
