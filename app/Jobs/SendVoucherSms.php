<?php

namespace App\Jobs;

use App\Models\Payment;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\Voucher;
use App\Services\Notifications\SmsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendVoucherSms implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $paymentId,
        public readonly int $subscriptionId,
        public readonly ?int $voucherId = null,
    ) {
    }

    public function handle(SmsService $sms): void
    {
        $payment = Payment::with('subscriber')->find($this->paymentId);

        if ($payment?->subscriber === null) {
            return;
        }

        $subscription = Subscription::find($this->subscriptionId);
        $voucher = $this->voucherId !== null ? Voucher::find($this->voucherId) : null;

        $company = (string) Setting::get('company.name', 'OnLink Net');
        $currency = (string) config('payment.currency', 'TZS');
        $amount = number_format((float) $payment->amount, 0);
        $pin = $voucher?->pin ?? '—';

        $message = sprintf(
            '%s: Payment of %s %s received. Your WiFi access PIN: %s. If you are not connected automatically, enter this PIN on the WiFi login page. Valid until %s.',
            $company,
            $currency,
            $amount,
            $pin,
            $subscription?->expires_at?->format('M d, H:i'),
        );

        $sms->send($payment->subscriber->phone, $message);
    }
}