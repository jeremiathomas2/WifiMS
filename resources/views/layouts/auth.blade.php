<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Authentication') | OnLink Net</title>
    <script>
        (function () {
            try {
                var storedTheme = localStorage.getItem('wifi-manage-theme');
                if (storedTheme === 'light' || storedTheme === 'dark') {
                    document.documentElement.setAttribute('data-theme', storedTheme);
                }
            } catch (error) {}
        }());
    </script>
    <link href="{{ asset('assets/css/fredoka.css') }}?v={{ filemtime(public_path('assets/css/fredoka.css')) }}" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/wifi-manage.css') }}?v={{ filemtime(public_path('assets/css/wifi-manage.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/ui-motion.css') }}?v={{ filemtime(public_path('assets/css/ui-motion.css')) }}">
    @stack('styles')
</head>
<body class="@yield('auth_body_class')">
    @php
        $authMode = trim($__env->yieldContent('auth_mode'));
        $authBranchCount = 0;
        $authDeviceCount = 0;
        $authMonthlyRevenue = 0.0;

        // The login page must still render before the application database has
        // been installed, for example during first-run and smoke testing.
        try {
            $authBranchCount = \App\Models\Branch::count();
            $authDeviceCount = \App\Models\Router::count() + \App\Models\AccessPoint::count();
            $authMonthlyRevenue = \App\Models\Payment::query()
                ->where('status', \App\Models\Payment::STATUS_SUCCESS)
                ->where('paid_at', '>=', now()->startOfMonth())
                ->sum('amount');
        } catch (\Throwable) {
            //
        }
    @endphp

    <div class="auth-background">
        <div class="auth-orb auth-orb-one"></div>
        <div class="auth-orb auth-orb-two"></div>
        <div class="auth-grid"></div>
    </div>

    <button type="button" class="theme-toggle auth-theme-toggle" data-theme-toggle onclick="toggleTheme()" aria-label="Toggle color mode" title="Toggle color mode">
        <span class="theme-toggle-icon moon"><i class="fas fa-moon"></i></span>
        <span class="theme-toggle-icon sun"><i class="fas fa-sun"></i></span>
    </button>

    @if ($authMode === 'minimal')
        <div class="auth-shell auth-shell-minimal">
            <section class="auth-panel auth-panel-centered">
                @yield('content')
            </section>
        </div>
    @else
        <div class="auth-shell">
            <section class="auth-brand">
                <div>
                    <span class="auth-kicker">WiFi Subscription Management</span>
                    <h1>Operate subscribers, payments, and network access from one control center.</h1>
                    <p>The authentication pages inherit the same visual language as the operations console so the entry experience stays aligned with the admin modules.</p>
                    <div class="auth-highlights">
                        <div class="auth-highlight"><strong>Subscriber lifecycle</strong><p>Provision users, renew plans, and manage hotspot credentials from one interface.</p></div>
                        <div class="auth-highlight"><strong>Billing visibility</strong><p>Track mobile money collections, voucher usage, and revenue reporting in real time.</p></div>
                        <div class="auth-highlight"><strong>Network operations</strong><p>Monitor MikroTik infrastructure, wireless signal health, and queue performance.</p></div>
                    </div>
                </div>
                <div class="summary-grid">
                    <div class="summary-card"><div class="summary-label">Connected branches</div><div class="summary-value">{{ number_format($authBranchCount) }}</div></div>
                    <div class="summary-card"><div class="summary-label">Managed devices</div><div class="summary-value">{{ number_format($authDeviceCount) }}</div></div>
                    <div class="summary-card"><div class="summary-label">Monthly revenue</div><div class="summary-value">{{ \App\Support\Money::formatShort($authMonthlyRevenue) }}</div></div>
                </div>
            </section>
            <section class="auth-panel">@yield('content')</section>
        </div>
    @endif

    @php
        $flashMessages = collect([
            'success' => session('success'),
            'status' => session('status'),
            'warning' => session('warning'),
            'error' => session('error'),
            'info' => session('info'),
        ])->filter()->map(fn (string $message, string $type) => [
            'type' => $type === 'status' ? 'success' : $type,
            'title' => match ($type) {
                'success', 'status' => 'Success',
                'warning' => 'Warning',
                'error' => 'Something went wrong',
                default => 'Notice',
            },
            'message' => $message,
        ])->values();
    @endphp
    <script>
        window.__csrfToken = @json(csrf_token());
        window.__flashMessages = @json($flashMessages);
    </script>
    <script src="{{ asset('assets/js/ui-motion.js') }}?v={{ filemtime(public_path('assets/js/ui-motion.js')) }}"></script>
    <script src="{{ asset('assets/js/wifi-manage.js') }}?v={{ filemtime(public_path('assets/js/wifi-manage.js')) }}"></script>
    @stack('scripts')
</body>
</html>
