<x-mail::message>
# Subscription Expiring Soon

Hello **{{ $subscription->subscriber?->name ?? 'Valued customer' }}**,

Your {{ $subscription->package?->name ?? 'internet' }} subscription is about to expire.

**Expires on:** {{ $subscription->expires_at?->format('M d, Y H:i') }}

To keep enjoying uninterrupted service, please renew before it expires.

<x-mail::button :url="url('/')">
Renew Now
</x-mail::button>

Regards,<br>
**OnLink Net**
</x-mail::message>
