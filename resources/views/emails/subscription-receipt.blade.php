<x-mail::message>
# Payment Receipt

Hello **{{ $payment->subscriber?->name ?? 'Valued customer' }}**,

Thank you for your payment of **TZS {{ number_format($payment->amount) }}** via {{ $payment->method_name ?? 'your payment method' }}.

**Reference:** {{ $payment->reference }}<br>
**Paid:** {{ $payment->paid_at?->format('M d, Y H:i') }}

<x-mail::table>
| | |
| --- | --- |
| Package | {{ $payment->package?->name ?? '—' }} |
| Subscription | {{ $payment->subscription?->package?->name ?? $payment->package?->name ?? '—' }} |
| Expires | {{ $payment->subscription?->expires_at?->format('M d, Y H:i') ?? '—' }} |
</x-mail::table>

Thank you for choosing OnLink Net.

Regards,<br>
**OnLink Net**
</x-mail::message>
