<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function name(): string;

    /**
     * Kick off the payment flow (STK push / checkout redirect / simulated).
     *
     * @return array<string, mixed>
     */
    public function initiate(Payment $payment): array;

    /**
     * Query the provider for the latest payment status.
     *
     * @return string One of Payment::STATUS_*
     */
    public function verify(Payment $payment): string;

    /**
     * Cryptographically verify an inbound provider webhook (HMAC signature)
     * before any state is changed. Fails closed when credentials are missing.
     */
    public function verifyWebhook(Request $request): bool;

    /**
     * Register a recurring-billing token for the payer behind this payment
     * (a full-consent MNO opt-in on the provider side). Returns null when the
     * gateway does not support tokenization; throws on provider failure.
     */
    public function tokenize(Payment $payment): ?string;

    /**
     * Place an automatic charge (renewal) using a previously stored token.
     * Must not require the customer to take any action.
     *
     * @return array<string, mixed>
     */
    public function recurringCharge(Payment $payment, string $token): array;
}
