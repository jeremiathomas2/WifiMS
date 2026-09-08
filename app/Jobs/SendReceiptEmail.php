<?php

namespace App\Jobs;

use App\Mail\SubscriptionReceipt;
use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendReceiptEmail implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $paymentId)
    {
    }

    public function handle(): void
    {
        if ((int) Setting::get('email.receipts_enabled', 0) !== 1) {
            return;
        }

        $payment = Payment::with('subscriber')->find($this->paymentId);

        if ($payment?->subscriber === null || $payment->subscriber->email === null || $payment->subscriber->email === '') {
            return;
        }

        Mail::to($payment->subscriber->email)->send(new SubscriptionReceipt($payment));
    }
}