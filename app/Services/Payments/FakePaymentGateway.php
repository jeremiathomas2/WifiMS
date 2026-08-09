<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Support\Str;

class FakePaymentGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'fake';
    }

    public function initiate(Payment $payment): array
    {
        $payment->update([
            'provider' => 'fake',
            'reference' => 'FAKE-'.strtoupper(Str::random(10)),
        ]);

        return [
            'success' => true,
            'reference' => $payment->reference,
            'message' => 'Payment simulated successfully.',
            'redirect' => null,
        ];
    }

    public function verify(Payment $payment): string
    {
        return Payment::STATUS_SUCCESS;
    }
}
