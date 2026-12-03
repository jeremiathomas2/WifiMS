<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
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
    <link href="{{ asset('assets/css/fredoka.css') }}?v={{ filemtime(public_path('assets/css/fredoka.css')) }}" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/wifi-manage.css') }}?v={{ filemtime(public_path('assets/css/wifi-manage.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/ui-motion.css') }}?v={{ filemtime(public_path('assets/css/ui-motion.css')) }}">
    @stack('styles')
</head>
<body>
    <div class="pjax-progress" id="pjaxProgress" aria-hidden="true"></div>
    <div class="mobile-overlay" id="mobileOverlay" onclick="toggleMobileSidebar()"></div>
    <div class="settings-overlay" id="settingsOverlay" onclick="closeSettings()"></div>
    @include('partials.app.sidebar')
    <div class="main-content">
        @include('partials.app.header')
        <div class="page-content" id="pageContent">@yield('content')</div>
        @include('partials.app.footer')
    </div>
    @include('partials.app.overlays')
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
    <script src="{{ asset('assets/js/notifications.js') }}?v={{ filemtime(public_path('assets/js/notifications.js')) }}"></script>
    <div id="pageScripts">@stack('scripts')</div>
</body>
</html>
