<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $company }} - WiFi Access</title>
<!--
  Self-contained captive portal page for RouterOS.
  Upload to /files on the hEX and point the hotspot profile's login-url at
  http://<router-ip>/login.html. RouterOS replaces $(...) macros when serving it.
  No external fonts/scripts: clients have no internet before authentication.
-->
<style>
  :root {
    --bg:#0d1117; --surface:#161b27; --surface-2:#1e2535;
    --line:rgba(255,255,255,.08); --text:#f1f5f9; --muted:#94a3b8; --dim:#64748b;
    --primary:#3b82f6; --secondary:#06b6d4; --green:#22c55e; --red:#ef4444; --gold:#f59e0b;
  }
  * { box-sizing:border-box; margin:0; padding:0; }
  body {
    font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;
    background:var(--bg); color:var(--text); line-height:1.55;
    min-height:100vh; padding:18px 14px 32px;
  }
  .wrap { max-width:680px; margin:0 auto; }
  .top { display:flex; align-items:center; gap:12px; margin-bottom:18px; }
  .logo {
    width:42px; height:42px; border-radius:13px; flex:none;
    background:linear-gradient(135deg,var(--primary),var(--secondary));
    display:flex; align-items:center; justify-content:center; font-size:19px; font-weight:800;
    box-shadow:0 6px 18px rgba(59,130,246,.3);
  }
  .brand { font-weight:800; font-size:17px; letter-spacing:-.2px; }
  .brand small { display:block; font-size:10px; font-weight:600; letter-spacing:1.4px; text-transform:uppercase; color:var(--dim); }
  .hero { text-align:center; margin:6px 0 22px; }
  .hero h1 { font-size:24px; font-weight:800; letter-spacing:-.5px; }
  .hero h1 span { color:var(--secondary); }
  .hero p { color:var(--muted); font-size:13px; margin-top:6px; }
  .card {
    background:var(--surface); border:1px solid var(--line); border-radius:20px;
    padding:20px; margin-bottom:16px;
  }
  .tabs { display:flex; gap:8px; margin-bottom:18px; }
  .tab {
    flex:1; padding:11px 10px; border:1px solid var(--line); border-radius:12px;
    background:var(--surface-2); color:var(--muted); font:inherit; font-size:13px; font-weight:700;
    cursor:pointer; transition:.18s ease;
  }
  .tab.active { background:linear-gradient(135deg,var(--primary),var(--secondary)); color:#fff; border-color:transparent; }
  .panel { display:none; }
  .panel.active { display:block; }
  .section-title { font-size:12px; text-transform:uppercase; letter-spacing:1px; color:var(--dim); font-weight:700; margin-bottom:12px; }
  .plans { display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:10px; }
  .plan {
    position:relative; display:block; cursor:pointer; border:1px solid var(--line);
    background:var(--surface-2); border-radius:15px; padding:14px; transition:.18s ease;
  }
  .plan:hover { transform:translateY(-2px); border-color:rgba(59,130,246,.45); }
  .plan.selected { border-color:var(--secondary); box-shadow:inset 0 0 0 1px var(--secondary); }
  .plan input { position:absolute; opacity:0; pointer-events:none; }
  .plan-name { font-size:11px; text-transform:uppercase; letter-spacing:.8px; color:var(--muted); font-weight:700; }
  .plan-price { font-size:23px; font-weight:800; margin:7px 0 1px; }
  .plan-price small { font-size:12px; color:var(--dim); font-weight:600; }
  .plan-meta { font-size:12px; color:var(--muted); }
  .plan-speed { display:inline-block; margin-top:8px; font-size:10px; font-weight:700; color:var(--secondary); background:rgba(6,182,212,.12); padding:3px 8px; border-radius:999px; }
  .plan-check { position:absolute; top:11px; right:11px; width:19px; height:19px; border-radius:50%; background:var(--bg); border:1px solid var(--line); display:flex; align-items:center; justify-content:center; font-size:10px; color:transparent; }
  .plan.selected .plan-check { background:var(--secondary); border-color:var(--secondary); color:#fff; }
  label.field { display:block; margin-top:14px; }
  label.field span { display:block; font-size:11px; text-transform:uppercase; letter-spacing:.8px; color:var(--dim); font-weight:700; margin-bottom:6px; }
  input[type=text], input[type=tel], input[type=password] {
    width:100%; padding:12px 14px; border-radius:12px; border:1px solid var(--line);
    background:var(--bg); color:var(--text); font:inherit; font-size:15px; outline:none;
  }
  input:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(59,130,246,.14); }
  .checkline { display:flex; align-items:center; gap:9px; margin-top:13px; font-size:13px; color:var(--muted); }
  .checkline input { width:16px; height:16px; accent-color:var(--primary); }
  .btn {
    width:100%; margin-top:16px; padding:13px 16px; border:0; border-radius:13px;
    background:linear-gradient(135deg,var(--primary),var(--secondary)); color:#fff;
    font:inherit; font-size:14px; font-weight:800; cursor:pointer; transition:.18s ease;
  }
  .btn:hover { transform:translateY(-2px); filter:brightness(1.07); }
  .btn:active { transform:translateY(0); }
  .btn.ghost { background:var(--surface-2); border:1px solid var(--line); color:var(--text); }
  .hint { font-size:12px; color:var(--dim); text-align:center; margin-top:11px; }
  .alert {
    display:none; align-items:center; gap:9px; padding:11px 13px; border-radius:12px;
    font-size:13px; margin-bottom:14px; background:rgba(239,68,68,.11);
    border:1px solid rgba(239,68,68,.35); color:#fca5a5; text-align:left;
  }
  .alert.show { display:flex; }
  .contact { display:grid; gap:10px; }
  .contact-row { display:flex; align-items:flex-start; gap:11px; font-size:13px; }
  .contact-row .ico {
    width:30px; height:30px; flex:none; border-radius:9px; background:var(--surface-2);
    display:flex; align-items:center; justify-content:center; color:var(--secondary); font-size:13px; font-weight:800;
  }
  .contact-row .k { font-size:10px; text-transform:uppercase; letter-spacing:.9px; color:var(--dim); font-weight:700; }
  .contact-row .v { color:var(--text); font-weight:600; word-break:break-word; }
  .contact-row a { color:var(--secondary); text-decoration:none; }
  .terms { font-size:11px; color:var(--dim); line-height:1.6; margin-top:14px; padding-top:12px; border-top:1px solid var(--line); }
  .footer { text-align:center; font-size:11px; color:var(--dim); margin-top:18px; }
  .busy { text-align:center; padding:34px 18px; }
  .busy .spin { width:38px; height:38px; margin:0 auto 14px; border-radius:50%; border:3px solid var(--line); border-top-color:var(--secondary); animation:spin .8s linear infinite; }
  @keyframes spin { to { transform:rotate(360deg); } }
  @media (max-width:480px) { .hero h1 { font-size:21px; } .card { padding:16px; } }
</style>
</head>
<body>
<div class="wrap">
  <div class="top">
    <div class="logo">W</div>
    <div class="brand">{{ $company }}<small>WiFi Hotspot</small></div>
  </div>

  <div id="connecting" class="card busy" style="display:none;">
    <div class="spin"></div>
    <strong>Connecting you to WiFi…</strong>
    <p class="hint">Please wait a moment.</p>
  </div>

  <div id="main">
    <div class="hero">
      <h1>Get <span>Online</span></h1>
      <p>Choose an access plan or enter your voucher PIN. You will be connected automatically.</p>
    </div>

    <div class="alert" id="alertBox"><span>!</span><span id="alertText"></span></div>

    <div class="card">
      <div class="tabs">
        <button type="button" class="tab active" onclick="switchTab('buy')">Buy Access</button>
        <button type="button" class="tab" onclick="switchTab('voucher')">Use Voucher</button>
      </div>

      <div class="panel active" id="panel-buy">
        <form method="post" action="{{ route('hotspot.subscribe.submit') }}" id="buyForm">
          @include('hotspot.partials.router-context')
          <div class="section-title">Select a plan</div>
          <div class="plans">
            @forelse ($packages as $package)
              <label class="plan" data-plan>
                <input type="radio" name="package_id" value="{{ $package->id }}" required>
                <span class="plan-check">✓</span>
                <div class="plan-name">{{ $package->name }}</div>
                <div class="plan-price">{{ $currency }} {{ number_format((float) $package->price, 0) }}</div>
                <div class="plan-meta">{{ $package->duration_label }}</div>
                @if ($package->speed_limit_mbps > 0)
                  <span class="plan-speed">{{ $package->speed_limit_mbps }} Mbps</span>
                @endif
              </label>
            @empty
              <p class="hint">No plans are available yet. Please use a voucher or contact support.</p>
            @endforelse
          </div>

          <label class="field">
            <span>Phone number (for payment prompt)</span>
            <input type="tel" name="phone" inputmode="tel" autocomplete="tel"
                   placeholder="e.g. 0712345678" maxlength="50" required>
          </label>

          <label class="checkline">
            <input type="checkbox" name="auto_renew" value="1">
            Renew automatically when my plan expires
          </label>

          <button type="submit" class="btn" @if ($packages->isEmpty()) disabled @endif>Subscribe &amp; Connect</button>
          <div class="hint">A payment prompt will be sent to your phone. Access starts as soon as it is confirmed.</div>
        </form>
      </div>

      <div class="panel" id="panel-voucher">
        <form method="post" action="{{ route('hotspot.voucher.submit') }}">
          @include('hotspot.partials.router-context')
          <div class="section-title">Enter your voucher PIN</div>
          <label class="field">
            <span>Voucher PIN</span>
            <input type="text" name="pin" inputmode="text" autocomplete="off"
                   placeholder="e.g. A1B2C3D4E5F6" maxlength="20" required
                   style="letter-spacing:2px;text-transform:uppercase;">
          </label>
          <label class="field">
            <span>Phone number (optional)</span>
            <input type="tel" name="phone" inputmode="tel" autocomplete="tel"
                   placeholder="e.g. 0712345678" maxlength="50">
          </label>
          <button type="submit" class="btn">Connect with Voucher</button>
          <div class="hint">Already purchased a plan? Use the PIN sent to your phone.</div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="section-title">Need help?</div>
      <div class="contact">
        <div class="contact-row">
          <div class="ico">C</div>
          <div><div class="k">Call support</div><div class="v">{{ $contact['phone'] }}</div></div>
        </div>
        <div class="contact-row">
          <div class="ico">W</div>
          <div><div class="k">WhatsApp</div><div class="v">{{ $contact['whatsapp'] }}</div></div>
        </div>
        <div class="contact-row">
          <div class="ico">@</div>
          <div><div class="k">Email</div><div class="v">{{ $contact['email'] }}</div></div>
        </div>
        <div class="contact-row">
          <div class="ico">L</div>
          <div><div class="k">Office</div><div class="v">{{ $contact['address'] }}</div></div>
        </div>
        <div class="contact-row">
          <div class="ico">H</div>
          <div><div class="k">Support hours</div><div class="v">{{ $contact['hours'] }}</div></div>
        </div>
      </div>
      <div class="terms">{{ $contact['terms'] }}</div>
    </div>

    <div class="footer">Powered by {{ $company }} · Secure hotspot access</div>
  </div>
</div>

<!-- RouterOS performs the real authorization when this form is posted. -->
<form id="rosLogin" action="$(link-login-only)" method="post" style="display:none;">
  <input type="hidden" name="username" id="rosUsername">
  <input type="hidden" name="name" id="rosName">
  <input type="hidden" name="password" id="rosPassword">
  <input type="hidden" name="dst" id="rosDst">
  <input type="hidden" name="popup" id="rosPopup">
</form>

<script>
  function switchTab(which) {
    var tabs = document.querySelectorAll('.tab');
    tabs[0].classList.toggle('active', which === 'buy');
    tabs[1].classList.toggle('active', which === 'voucher');
    document.getElementById('panel-buy').classList.toggle('active', which === 'buy');
    document.getElementById('panel-voucher').classList.toggle('active', which === 'voucher');
    hideError();
  }

  function showError(message) {
    document.getElementById('alertText').textContent = message;
    document.getElementById('alertBox').classList.add('show');
  }

  function hideError() {
    document.getElementById('alertBox').classList.remove('show');
  }

  document.querySelectorAll('[data-plan]').forEach(function (plan) {
    plan.addEventListener('click', function () {
      document.querySelectorAll('[data-plan]').forEach(function (p) { p.classList.remove('selected'); });
      plan.classList.add('selected');
    });
  });

  (function () {
    var params = new URLSearchParams(window.location.search);
    var error = params.get('error');

    if (error) {
      showError(error);
      switchTab('voucher');
    }

    var username = params.get('username');
    var password = params.get('password');

    if (username && password) {
      document.getElementById('rosUsername').value = username;
      document.getElementById('rosName').value = username;
      document.getElementById('rosPassword').value = password;
      document.getElementById('rosDst').value = params.get('dst') || '';
      document.getElementById('rosPopup').value = params.get('popup') || '';
      document.getElementById('main').style.display = 'none';
      document.getElementById('connecting').style.display = 'block';
      history.replaceState(null, '', window.location.pathname);
      document.getElementById('rosLogin').submit();
    }
  }());
</script>
</body>
</html>
