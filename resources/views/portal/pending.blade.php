<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm Payment - {{ $company }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --brand-primary: #3b82f6;
            --brand-secondary: #06b6d4;
            --neu-bg: #161b27;
            --neu-surface: #1e2535;
            --neu-light: rgba(255, 255, 255, .09);
            --neu-dark: rgba(0, 0, 0, .55);
            --neu-shadow-lg: 8px 8px 20px var(--neu-dark), -8px -8px 20px var(--neu-light);
            --neu-shadow-sm: 5px 5px 10px var(--neu-dark), -5px -5px 10px var(--neu-light);
            --neu-shadow-inset: inset 4px 4px 9px var(--neu-dark), inset -4px -4px 9px var(--neu-light);
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
            --green: #22c55e;
            --red: #ef4444;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--neu-bg);
            color: var(--text-primary);
            font-size: 14px;
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .pay-card {
            width: 100%;
            max-width: 420px;
            background: var(--neu-surface);
            border: none;
            border-radius: 24px;
            padding: 30px 26px;
            text-align: center;
            box-shadow: var(--neu-shadow-lg);
        }
        .pay-icon {
            width: 68px;
            height: 68px;
            margin: 0 auto 18px;
            border-radius: 50%;
            background: var(--neu-surface);
            box-shadow: var(--neu-shadow-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--brand-primary);
            font-size: 26px;
        }
        .pay-icon .fa-spinner { font-size: 28px; }
        .pay-icon.done { background: rgba(34, 197, 94, .1); box-shadow: var(--neu-shadow-inset), 0 0 0 2px var(--green); color: var(--green); }
        .pay-icon.failed { background: rgba(239, 68, 68, .1); box-shadow: var(--neu-shadow-inset), 0 0 0 2px var(--red); color: var(--red); }
        .pay-card h1 { font-size: 19px; font-weight: 700; }
        .pay-card p { color: var(--text-secondary); font-size: 13px; margin-top: 8px; }
        .pay-summary {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            background: var(--neu-surface); border: none; border-radius: 14px;
            padding: 12px 16px; margin: 18px 0;
            box-shadow: var(--neu-shadow-inset);
        }
        .pay-summary .label { font-size: 11px; color: var(--text-muted); text-transform: uppercase; letter-spacing: .6px; }
        .pay-summary .value { font-size: 15px; font-weight: 700; }
        .pay-summary .value.ref { font-size: 12px; font-weight: 600; color: var(--text-secondary); font-family: ui-monospace, monospace; }
        .pay-status { font-size: 12px; color: var(--text-muted); margin-top: 14px; min-height: 18px; }
        .pay-status a { color: var(--brand-primary); text-decoration: none; }
        .alert {
            padding: 11px 14px; border-radius: 12px; font-size: 13px; margin-top: 14px;
            border: 1px solid; display: none; align-items: center; gap: 8px; text-align: left;
        }
        .alert-error { background: rgba(239, 68, 68, .12); color: var(--red); border-color: rgba(239, 68, 68, .3); }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            margin-top: 16px; padding: 11px 18px; border-radius: 14px; border: none;
            font-size: 14px; font-weight: 600; cursor: pointer; color: #fff;
            background: linear-gradient(135deg, var(--brand-primary), var(--brand-secondary));
            box-shadow: var(--neu-shadow-sm);
            transition: transform .16s ease, box-shadow .2s ease;
            display: none;
        }
        .btn:hover { transform: translateY(-2px); box-shadow: var(--neu-shadow-lg); }
        .btn:active { transform: translateY(1px); box-shadow: var(--neu-shadow-inset); }
    </style>
</head>
<body>

<div class="pay-card">
    <div class="pay-icon" id="payIcon"><i class="fas fa-spinner"></i></div>
    <h1 id="title">Confirm the Payment Prompt</h1>
    <p id="subtitle">Check your phone and enter your M-Pesa PIN to approve the payment. We are waiting for confirmation...</p>

    <div class="pay-summary">
        <div>
            <div class="label">Amount</div>
            <div class="value">{{ $currency ?? 'TZS' }} {{ number_format((float) $payment->amount, 0) }}</div>
        </div>
        <div>
            <div class="label">Package</div>
            <div class="value">{{ $payment->package?->name ?? '—' }}</div>
        </div>
    </div>
    <div class="pay-summary" style="margin-top:0">
        <div>
            <div class="label">Reference</div>
            <div class="value ref">{{ $payment->reference }}</div>
        </div>
    </div>

    <div class="alert alert-error" id="alertBox"></div>

    <div class="pay-status" id="statusLine">Waiting for payment confirmation...</div>

    <a href="{{ route('portal.index') }}" class="btn" id="retryBtn"><i class="fas fa-arrow-left"></i> Back to Portal</a>
</div>

<script>
    (function () {
        var url = '{{ route('portal.status', ['payment' => $payment->id, 'token' => $token]) }}';
        var attempts = 0;
        var MAX_ATTEMPTS = 30;
        var icon = document.getElementById('payIcon');
        var title = document.getElementById('title');
        var subtitle = document.getElementById('subtitle');
        var statusLine = document.getElementById('statusLine');
        var alertBox = document.getElementById('alertBox');
        var retryBtn = document.getElementById('retryBtn');

        function setState(kind) {
            icon.className = 'pay-icon ' + (kind === 'done' ? 'done' : kind === 'failed' ? 'failed' : '');
            icon.innerHTML = kind === 'done' ? '<i class="fas fa-check"></i>' : kind === 'failed' ? '<i class="fas fa-times"></i>' : '<i class="fas fa-spinner"></i>';
        }

        function poll() {
            fetch(url, {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            })
            .then(function (response) {
                if (!response.ok) return response.json().then(function (body) {
                    throw new Error(body.message || 'Status check failed.');
                });
                return response.json();
            })
            .then(function (data) {
                attempts++;

                if (data.status === 'success') {
                    setState('done');
                    title.textContent = 'Payment Confirmed';
                    subtitle.textContent = 'Your internet is being activated.';
                    statusLine.textContent = 'Redirecting you...';
                    setTimeout(function () { window.location.href = data.redirect || '{{ route('portal.success') }}'; }, 900);
                    return;
                }

                if (data.status === 'failed') {
                    setState('failed');
                    title.textContent = 'Payment Not Completed';
                    subtitle.textContent = 'The payment was not received. Please try again.';
                    statusLine.textContent = '';
                    alertBox.textContent = 'If you already paid, please contact support before paying again.';
                    alertBox.style.display = 'flex';
                    retryBtn.style.display = 'inline-flex';
                    return;
                }

                if (data.status === 'error') {
                    setState('failed');
                    title.textContent = 'Something Went Wrong';
                    subtitle.textContent = '';
                    statusLine.textContent = '';
                    alertBox.textContent = data.message || 'Please try again in a moment.';
                    alertBox.style.display = 'flex';
                    retryBtn.style.display = 'inline-flex';
                    return;
                }

                statusLine.textContent = 'Still waiting for confirmation... (' + Math.min(attempts, MAX_ATTEMPTS) + '/' + MAX_ATTEMPTS + ')';

                if (attempts >= MAX_ATTEMPTS) {
                    setState('failed');
                    title.textContent = 'Still Waiting';
                    subtitle.textContent = 'If you completed the payment, it may take a moment to reflect.';
                    alertBox.textContent = 'You can try again in a minute. Your payment will still be recorded if it went through.';
                    alertBox.style.display = 'flex';
                    retryBtn.style.display = 'inline-flex';
                    return;
                }

                setTimeout(poll, 3000);
            })
            .catch(function (error) {
                setState('failed');
                title.textContent = 'Connection Problem';
                subtitle.textContent = '';
                statusLine.textContent = '';
                alertBox.textContent = error.message || 'Could not reach the server. Check your connection and try again.';
                alertBox.style.display = 'flex';
                retryBtn.style.display = 'inline-flex';
            });
        }

        poll();
    }());
</script>
</body>
</html>
