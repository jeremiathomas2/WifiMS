<?php

namespace App\Services\Payments;

use App\Models\Payment;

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
}
