<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connected - {{ $company }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --brand-primary: #3b82f6;
            --brand-secondary: #06b6d4;
            --bg: #0d1117;
            --card-bg: #161b27;
            --card-border: rgba(255, 255, 255, .08);
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
            --input-bg: #1e2535;
            --input-border: rgba(255, 255, 255, .1);
            --green: #22c55e;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text-primary);
            font-size: 14px;
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .ok-card {
            width: 100%;
            max-width: 440px;
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 28px 24px;
        }
        .ok-badge {
            width: 64px; height: 64px; margin: 0 auto 16px; border-radius: 50%;
            background: rgba(34, 197, 94, .15); border: 2px solid var(--green);
            display: flex; align-items: center; justify-content: center;
            color: var(--green); font-size: 26px;
        }
        .ok-card h1 { text-align: center; font-size: 20px; font-weight: 800; }
        .ok-card .sub { text-align: center; color: var(--text-secondary); font-size: 13px; margin-top: 6px; }
        .ok-details { margin-top: 20px; }
        .ok-detail {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            padding: 11px 14px; background: var(--input-bg); border: 1px solid var(--input-border);
            border-radius: 10px; margin-bottom: 10px;
        }
        .ok-detail .lbl { font-size: 11px; color: var(--text-muted); text-transform: uppercase; letter-spacing: .6px; }
        .ok-detail .val { font-size: 14px; font-weight: 700; }
        .ok-detail .val.mono { font-family: 'JetBrains Mono', monospace; letter-spacing: 1px; color: var(--brand-secondary); font-weight: 600; }
        .ok-pin-box {
            margin-top: 18px; padding: 16px; border-radius: 12px; text-align: center;
            background: linear-gradient(135deg, rgba(59, 130, 246, .12), rgba(6, 182, 212, .06));
            border: 1px dashed var(--brand-primary);
        }
        .ok-pin-box .lbl { font-size: 11px; color: var(--text-muted); text-transform: uppercase; letter-spacing: .6px; margin-bottom: 6px; }
        .ok-pin-box .pin {
            font-family: 'JetBrains Mono', monospace; font-size: 24px; font-weight: 600; letter-spacing: 3px; color: var(--text-primary);
            user-select: all;
        }
        .ok-note {
            margin-top: 16px; font-size: 12px; color: var(--text-secondary); text-align: center;
            background: var(--input-bg); border: 1px solid var(--input-border); border-radius: 10px; padding: 12px;
        }
        .ok-note strong { color: var(--green); }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            margin-top: 18px; padding: 12px 16px; border-radius: 10px; border: none;
            font-size: 14px; font-weight: 600; cursor: pointer; color: #fff; text-decoration: none;
            background: linear-gradient(135deg, var(--brand-primary), var(--brand-secondary));
            width: 100%;
        }
    </style>
</head>
<body>

<div class="ok-card">
    <div class="ok-badge"><i class="fas fa-wifi"></i></div>
    <h1>You're Connected!</h1>
    <p class="sub">Your internet access is now active. Keep your credentials below.</p>

    @if ($connected)
        <div class="ok-details">
            <div class="ok-detail">
                <div class="lbl">Package</div>
                <div class="val">{{ $connected['package'] ?? '—' }}</div>
            </div>
            <div class="ok-detail">
                <div class="lbl">Active Until</div>
                <div class="val">{{ $connected['expires_at'] ?? '—' }}</div>
            </div>
            <div class="ok-detail">
                <div class="lbl">Hotspot Username</div>
                <div class="val mono">{{ $connected['username'] ?? '—' }}</div>
            </div>
            <div class="ok-detail">
                <div class="lbl">Hotspot Password</div>
                <div class="val mono">{{ $connected['password'] ?? '—' }}</div>
            </div>
        </div>

        <div class="ok-pin-box">
            <div class="lbl">Your Access PIN</div>
            <div class="pin">{{ $connected['pin'] ?? '—' }}</div>
        </div>

        <div class="ok-note">
            <strong>If you are not connected automatically,</strong> open the WiFi login page and enter the PIN above
            (or the hotspot username/password). @if (($connected['via'] ?? null) === 'mobile') A copy of this PIN has been sent to you by SMS. @endif
        </div>
    @else
        <div class="ok-note">
            Your internet has been activated. If you need to reconnect, enter your voucher PIN or hotspot username and
            password on the WiFi login page. <a href="{{ route('portal.index') }}" style="color:var(--brand-secondary);text-decoration:none;">Back to portal</a>
        </div>
    @endif

    <a href="{{ route('portal.index') }}" class="btn"><i class="fas fa-arrow-left"></i> Back to Portal</a>
</div>

</body>
</html>
