<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $company }}</title>
    <meta http-equiv="refresh" content="0; url={{ $portal }}">
    <link href="{{ asset('assets/css/fredoka.css') }}?v={{ filemtime(public_path('assets/css/fredoka.css')) }}" rel="stylesheet">
</head>
<body style="font-family:'Fredoka',sans-serif;background:#0d1117;color:#e6edf3;min-height:100vh;display:flex;align-items:center;justify-content:center;margin:0;">
    <div style="text-align:center;padding:24px;max-width:420px;">
        <h1 style="font-size:22px;margin:0 0 8px;color:#e6edf3;">{{ $company }}</h1>
        <p style="color:#9aa4b2;margin:0 0 16px;">WiFi hotspot is on. You are being redirected to the login page.</p>
        <a href="{{ $portal }}" style="color:#58a6ff;">Continue</a>
    </div>
</body>
</html>