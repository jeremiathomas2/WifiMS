<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $company }} - Get Connected</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --brand-primary: #3b82f6;
            --brand-secondary: #06b6d4;
            --brand-accent: #8b5cf6;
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
            --gold: #f59e0b;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--neu-bg);
            color: var(--text-primary);
            font-size: 14px;
            line-height: 1.6;
            min-height: 100vh;
        }
        .portal-topbar {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 20px;
            background: var(--neu-surface);
            border-bottom: 1px solid rgba(255, 255, 255, .04);
            box-shadow: var(--neu-shadow-sm);
        }
        .portal-logo {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--brand-primary), var(--brand-secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 16px;
            box-shadow: var(--neu-shadow-sm), 0 6px 16px rgba(59, 130, 246, .35);
        }
        .portal-brand-name { font-weight: 700; font-size: 15px; }
        .portal-brand-tag { font-size: 11px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; }
        .portal-body { max-width: 860px; margin: 0 auto; padding: 24px 20px 48px; }
        .portal-hero { text-align: center; padding: 20px 0 26px; }
        .portal-hero h1 { font-size: 26px; font-weight: 800; letter-spacing: -.4px; }
        .portal-hero h1 span { background: linear-gradient(135deg, var(--brand-primary), var(--brand-secondary)); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .portal-hero p { color: var(--text-secondary); max-width: 460px; margin: 8px auto 0; font-size: 13px; }

        .portal-section { margin-top: 28px; }
        .portal-section-head { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; }
        .portal-section-head i {
            width: 32px; height: 32px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            background: var(--neu-surface); color: var(--brand-primary); box-shadow: var(--neu-shadow-sm);
        }
        .portal-section-head h2 { font-size: 15px; font-weight: 700; }
        .portal-section-head span { font-size: 12px; color: var(--text-muted); }

        .plan-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 16px; }
        .plan-card {
            position: relative;
            background: var(--neu-surface);
            border: none;
            border-radius: 18px;
            padding: 18px;
            cursor: pointer;
            box-shadow: var(--neu-shadow-sm);
            transition: box-shadow .2s ease, transform .16s ease;
        }
        .plan-card input { position: absolute; opacity: 0; pointer-events: none; }
        .plan-card:hover { box-shadow: var(--neu-shadow-lg); transform: translateY(-2px); }
        .plan-card:active { box-shadow: var(--neu-shadow-inset); transform: translateY(1px); }
        .plan-card.selected {
            background: linear-gradient(145deg, var(--neu-surface), #1a2233);
            box-shadow: var(--neu-shadow-inset), 0 0 0 1px rgba(59, 130, 246, .5);
        }
        .plan-card.selected .plan-name { color: var(--brand-secondary); }
        .plan-card.featured { box-shadow: var(--neu-shadow-lg), 0 0 0 1px rgba(59, 130, 246, .22); }
        .plan-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .plan-name { font-size: 12px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: .6px; transition: color .2s ease; }
        .plan-badge { background: linear-gradient(135deg, var(--brand-primary), var(--brand-secondary)); color: #fff; font-size: 10px; font-weight: 600; padding: 3px 9px; border-radius: 999px; box-shadow: var(--neu-shadow-sm); }
        .plan-price { font-size: 30px; font-weight: 800; margin: 10px 0 2px; }
        .plan-currency { font-size: 13px; color: var(--text-muted); vertical-align: super; font-weight: 600; }
        .plan-duration { font-size: 13px; color: var(--text-secondary); }
        .plan-desc { font-size: 12px; color: var(--text-muted); margin-top: 10px; }
        .plan-check {
            position: absolute; top: 14px; right: 14px; width: 22px; height: 22px;
            border-radius: 50%; background: var(--neu-surface); box-shadow: var(--neu-shadow-sm);
            display: flex; align-items: center; justify-content: center;
            color: transparent; font-size: 10px; transition: all .2s ease;
        }
        .plan-card.selected .plan-check {
            background: linear-gradient(135deg, var(--brand-primary), var(--brand-secondary));
            box-shadow: var(--neu-shadow-sm), 0 4px 12px rgba(59, 130, 246, .45);
            color: #fff;
        }

        .portal-card {
            background: var(--neu-surface);
            border: none;
            border-radius: 24px;
            padding: 22px;
            box-shadow: var(--neu-shadow-lg);
        }
        .field { margin-bottom: 14px; }
        .field label { display: block; font-size: 12px; font-weight: 600; color: var(--text-secondary); margin-bottom: 6px; }
        .field input {
            width: 100%;
            padding: 12px 16px;
            background: var(--neu-surface);
            border: none;
            border-radius: 14px;
            box-shadow: var(--neu-shadow-inset);
            color: var(--text-primary);
            font-size: 14px;
            outline: none;
            transition: box-shadow .2s ease;
        }
        .field input::placeholder { color: var(--text-muted); }
        .field input:focus { box-shadow: var(--neu-shadow-inset), 0 0 0 3px rgba(59, 130, 246, .28); }
        .field .hint { font-size: 11px; color: var(--text-muted); margin-top: 6px; }
        .selected-plan-row {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            background: var(--neu-surface); border: none; border-radius: 14px; padding: 12px 16px; margin-bottom: 16px;
            box-shadow: var(--neu-shadow-inset);
        }
        .selected-plan-row .sp-name { font-weight: 700; font-size: 14px; }
        .selected-plan-row .sp-meta { font-size: 12px; color: var(--text-muted); }
        .selected-plan-row .sp-price { font-weight: 700; color: var(--brand-secondary); font-size: 16px; }

        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            width: 100%; padding: 13px 16px; border-radius: 14px; border: none;
            font-size: 14px; font-weight: 600; cursor: pointer; color: #fff;
            box-shadow: var(--neu-shadow-sm);
            transition: transform .16s ease, box-shadow .2s ease;
        }
        .btn-pay { background: linear-gradient(135deg, var(--brand-primary), var(--brand-secondary)); }
        .btn-voucher { background: linear-gradient(135deg, var(--green), #16a34a); }
        .btn:hover { transform: translateY(-2px); box-shadow: var(--neu-shadow-lg); }
        .btn:active { transform: translateY(1px); box-shadow: var(--neu-shadow-inset); }
        .btn:disabled { opacity: .55; cursor: not-allowed; transform: none; }

        .or-divider { display: flex; align-items: center; gap: 12px; color: var(--text-muted); font-size: 12px; text-transform: uppercase; letter-spacing: 1px; margin: 26px 0; }
        .or-divider:before, .or-divider:after { content: ''; flex: 1; height: 1px; background: var(--neu-dark); }

        .alert {
            padding: 11px 14px; border-radius: 12px; font-size: 13px; margin-bottom: 14px;
            border: 1px solid; display: flex; align-items: center; gap: 8px;
        }
        .alert-error { background: rgba(239, 68, 68, .12); color: var(--red); border-color: rgba(239, 68, 68, .3); }
        .alert-success { background: rgba(34, 197, 94, .12); color: var(--green); border-color: rgba(34, 197, 94, .3); }

        .portal-footer { text-align: center; color: var(--text-muted); font-size: 12px; padding: 24px 20px 36px; }
        @media (min-width: 720px) {
            .portal-body { padding: 32px 24px 56px; }
            .portal-hero h1 { font-size: 32px; }
        }
    </style>
</head>
<body>

<div class="portal-topbar">
    <div class="portal-logo"><i class="fas fa-wifi"></i></div>
    <div>
        <div class="portal-brand-name">{{ $company }}</div>
        <div class="portal-brand-tag">{{ $city }}</div>
    </div>
</div>

<div class="portal-body">
    <div class="portal-hero">
        <h1>Get Connected <span>In Seconds</span></h1>
        <p>Pick a package and pay with M-Pesa, or enter a voucher PIN you already have. Your internet will be activated automatically.</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> {{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('portal.pay') }}" id="payForm">
        @csrf

        <div class="portal-section">
            <div class="portal-section-head">
                <i class="fas fa-tag"></i>
                <div>
                    <h2>Choose a Package</h2>
                    <span>Select the plan that fits your needs</span>
                </div>
            </div>

            <div class="plan-grid">
                @forelse ($packages as $package)
                    <label class="plan-card {{ $package->is_featured ? 'featured' : '' }} {{ old('package_id') == $package->id || $loop->first ? 'selected' : '' }}">
                        <input type="radio" name="package_id" value="{{ $package->id }}"
                               data-name="{{ $package->name }}" data-price="{{ number_format((float) $package->price, 0) }}"
                               data-duration="{{ $package->duration_label }}"
                               {{ (old('package_id') == $package->id) || ($loop->first && ! old('package_id')) ? 'checked' : '' }}>
                        <span class="plan-check"><i class="fas fa-check"></i></span>
                        <div class="plan-top">
                            <span class="plan-name">{{ $package->name }}</span>
                            @if ($package->is_featured)
                                <span class="plan-badge">Popular</span>
                            @endif
                        </div>
                        <div class="plan-price"><span class="plan-currency">{{ $currency }}</span> {{ number_format((float) $package->price, 0) }}</div>
                        <div class="plan-duration"><i class="far fa-clock"></i> {{ $package->duration_label }}</div>
                        @if ($package->description)
                            <div class="plan-desc">{{ $package->description }}</div>
                        @endif
                    </label>
                @empty
                    <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> No packages are available right now. Please check back later.</div>
                @endforelse
            </div>

            @error('package_id')
                <div class="alert alert-error" style="margin-top:14px"><i class="fas fa-exclamation-circle"></i> {{ $message }}</div>
            @enderror
        </div>

        <div class="portal-section">
            <div class="portal-section-head">
                <i class="fas fa-mobile-alt"></i>
                <div>
                    <h2>Pay with Mobile Money</h2>
                    <span>Enter your M-Pesa number to receive a payment prompt</span>
                </div>
            </div>

            <div class="portal-card">
                <div class="selected-plan-row" id="selectedPlanRow">
                    <div>
                        <div class="sp-name" id="selectedPlanName">{{ $packages->first()?->name ?? 'No package available' }}</div>
                        <div class="sp-meta" id="selectedPlanMeta">{{ $packages->first()?->duration_label ?? '—' }}</div>
                    </div>
                    <div class="sp-price" id="selectedPlanPrice">{{ $packages->first() ? $currency.' '.number_format((float) $packages->first()->price, 0) : '—' }}</div>
                </div>

                <div class="field">
                    <label for="pay_phone">Mobile Money Number</label>
                    <input type="tel" name="phone" id="pay_phone" inputmode="tel" autocomplete="tel"
                           placeholder="07XX XXX XXX" value="{{ old('phone') }}" required>
                    <div class="hint">You will receive an M-Pesa prompt. Confirm it to activate your internet.</div>
                </div>

                <div class="field">
                    <label class="consent">
                        <input type="checkbox" name="auto_renew" value="1" {{ old('auto_renew') ? 'checked' : '' }}>
                        <span>Renew my subscription automatically when it expires. I understand I can stop this any time by contacting us.</span>
                    </label>
                </div>

                @error('pay')
                    <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> {{ $message }}</div>
                @enderror

                <button type="submit" class="btn btn-pay" @if ($packages->isEmpty()) disabled @endif>
                    <i class="fas fa-wifi"></i> Pay &amp; Connect
                </button>
            </div>
        </div>
    </form>

    <div class="or-divider">or</div>

    <form method="POST" action="{{ route('portal.voucher') }}">
        @csrf

        <div class="portal-section">
            <div class="portal-section-head">
                <i class="fas fa-ticket-alt"></i>
                <div>
                    <h2>I Have a Voucher</h2>
                    <span>Already bought a voucher? Enter the PIN to connect</span>
                </div>
            </div>

            <div class="portal-card">
                <div class="field">
                    <label for="voucher_pin">Voucher PIN</label>
                    <input type="text" name="pin" id="voucher_pin" autocomplete="off" maxlength="20"
                           placeholder="XXXX-XXXX-XXXX" value="{{ old('pin') }}" required>
                    <div class="hint">Check your SMS or the scratch card for the PIN.</div>
                </div>

                @error('voucher')
                    <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> {{ $message }}</div>
                @enderror

                <button type="submit" class="btn btn-voucher">
                    <i class="fas fa-plug"></i> Connect Now
                </button>
            </div>
        </div>
    </form>
</div>

<div class="portal-footer">Powered by {{ $company }} &middot; Customer Portal</div>

<script>
    (function () {
        var cards = Array.prototype.slice.call(document.querySelectorAll('.plan-card'));
        var payForm = document.getElementById('payForm');

        if (payForm) {
            payForm.addEventListener('submit', function () {
                var btn = payForm.querySelector('button[type="submit"]');
                if (btn) {
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fas fa-spinner"></i> Sending payment request...';
                }
            });
        }

        function refreshSelected(checked) {
            if (!checked) return;
            var name = checked.getAttribute('data-name');
            var price = checked.getAttribute('data-price');
            var duration = checked.getAttribute('data-duration');
            var nameEl = document.getElementById('selectedPlanName');
            var metaEl = document.getElementById('selectedPlanMeta');
            var priceEl = document.getElementById('selectedPlanPrice');
            if (nameEl) nameEl.textContent = name;
            if (metaEl) metaEl.textContent = duration;
            if (priceEl) priceEl.textContent = '{{ $currency }} ' + price;
        }

        cards.forEach(function (card) {
            var input = card.querySelector('input[name="package_id"]');
            card.addEventListener('click', function () {
                if (!input) return;
                input.checked = true;
                cards.forEach(function (other) { other.classList.remove('selected'); });
                card.classList.add('selected');
                refreshSelected(input);
            });
            if (input && input.checked) {
                refreshSelected(input);
            }
        });
    }());
</script>
</body>
</html>
