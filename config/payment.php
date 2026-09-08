<?php

return [

    'gateway' => env('PAYMENT_GATEWAY', 'fake'),

    'currency' => env('PAYMENT_CURRENCY', 'TZS'),

    /*
    |--------------------------------------------------------------------------
    | Automatic (consent-based) renewal
    |--------------------------------------------------------------------------
    | When enabled, subscribers who gave consent and whose subscription expires
    | inside the renewal window are automatically charged via the payment
    | gateway. Failures are retried up to max_attempts within window_hours.
    | A 24h grace period keeps service active while a renewal is still pending.
    */
    'billing' => [
        'auto_renew' => [
            'enabled' => env('BILLING_AUTO_RENEW', true),
            'window_hours' => (int) env('BILLING_RENEW_WINDOW_HOURS', 24),
            'max_attempts' => (int) env('BILLING_RENEW_MAX_ATTEMPTS', 3),
            'grace_hours' => (int) env('BILLING_GRACE_HOURS', 24),
        ],
    ],

];