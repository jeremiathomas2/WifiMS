<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;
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

    public function verifyWebhook(Request $request): bool
    {
        return true;
    }

    public function tokenize(Payment $payment): ?string
    {
        return 'FAKE-RECURRING-'.strtoupper(Str::random(16));
    }

    public function recurringCharge(Payment $payment, string $token): array
    {
        $payment->update([
            'provider' => 'fake',
            'reference' => 'AUTO-'.strtoupper(Str::random(10)),
        ]);

        return [
            'success' => true,
            'reference' => $payment->reference,
            'message' => 'Recurring charge simulated successfully.',
        ];
    }
}
