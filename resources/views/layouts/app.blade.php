<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') | OnLink Net</title>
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
<body>
    <div class="mobile-overlay" id="mobileOverlay" onclick="toggleMobileSidebar()"></div>
    <div class="settings-overlay" id="settingsOverlay" onclick="closeSettings()"></div>
    @include('partials.app.sidebar')
    <div class="main-content">
        @include('partials.app.header')
        <div class="page-content">@yield('content')</div>
        @include('partials.app.footer')
    </div>
    @include('partials.app.overlays')
    @stack('scripts')
    <script src="{{ asset('assets/js/wifi-manage.js') }}?v={{ filemtime(public_path('assets/js/wifi-manage.js')) }}"></script>
</body>
</html>
