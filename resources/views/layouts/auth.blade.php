<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/wifi-manage.css') }}?v={{ filemtime(public_path('assets/css/wifi-manage.css')) }}">
</head>
<body class="@yield('auth_body_class')">
    @php($authMode = trim($__env->yieldContent('auth_mode')))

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
                    <div class="summary-card"><div class="summary-label">Connected branches</div><div class="summary-value">4</div></div>
                    <div class="summary-card"><div class="summary-label">Managed devices</div><div class="summary-value">10</div></div>
                    <div class="summary-card"><div class="summary-label">Monthly revenue</div><div class="summary-value">TZS 2.4M</div></div>
                </div>
            </section>
            <section class="auth-panel">@yield('content')</section>
        </div>
    @endif

    <script src="{{ asset('assets/js/wifi-manage.js') }}?v={{ filemtime(public_path('assets/js/wifi-manage.js')) }}"></script>
</body>
</html>
