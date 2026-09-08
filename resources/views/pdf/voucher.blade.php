<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $company }} vouchers</title>
    <style>
        @page { margin: 8mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #0d1117; font-size: 11px; }
        .voucher {
            border: 1px solid #c9d1d9;
            border-radius: 6px;
            padding: 12px 16px;
            margin-bottom: 8px;
            page-break-inside: avoid;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .voucher h2 { margin: 0 0 2px; font-size: 16px; }
        .voucher .meta { color: #57606a; margin: 0 0 6px; }
        .voucher .pin { font-size: 22px; letter-spacing: 2px; color: #0969da; font-weight: bold; }
        .voucher .info { text-align: right; }
        .foot { margin-top: 10px; color: #57606a; text-align: center; font-size: 9px; }
    </style>
</head>
<body>
    @foreach ($vouchers as $voucher)
        <div class="voucher">
            <div>
                <h2>{{ $company }}</h2>
                <p class="meta">
                    {{ $voucher->package?->name ?? 'WiFi' }} ·
                    {{ number_format((float) $voucher->amount, 2) }}
                    {{ $currency }}<br>
                    {{ $city }}{{ $city !== '' ? ' · ' : '' }}{{ $voucher->created_at?->format('d M Y') ?? now()->format('d M Y') }}
                </p>
                <p class="pin">{{ $voucher->pin }}</p>
            </div>
            <div class="info">
                <strong>{{ $currency }}</strong><br>
                <span style="font-size: 10px;">WiFi voucher PIN</span>
            </div>
        </div>
    @endforeach
    <div class="foot">{{ $company }} &middot; WiFi Hotspot Vouchers</div>
</body>
</html>