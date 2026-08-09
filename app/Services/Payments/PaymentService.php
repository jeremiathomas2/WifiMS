<?php

namespace App\Services\Payments;

use App\Mail\SubscriptionReceipt;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\Subscription;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(private readonly PaymentGateway $gateway)
    {
    }

    /**
     * Create a pending payment and initiate the provider flow.
     *
     * @return array{payment: Payment, initiate: array<string, mixed>}
     */
    public function initiate(Subscriber $subscriber, Package $package, PaymentMethod $method): array
    {
        $payment = Payment::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'method_id' => $method->id,
            'method_name' => $method->name,
            'reference' => 'TXN-'.now()->format('Y').'-'.strtoupper(Str::random(8)),
            'amount' => $package->price,
            'status' => Payment::STATUS_PENDING,
            'provider' => $this->gateway->name(),
        ]);

        $initiate = $this->gateway->initiate($payment);

        $payment->refresh();

        return ['payment' => $payment, 'initiate' => $initiate];
    }

    /**
     * Mark a payment successful and provision the subscription. The new plan
     * starts from the moment of payment (extending any still-active plan).
     */
    public function complete(Payment $payment): Subscription
    {
        $payment->markAs(Payment::STATUS_SUCCESS);

        $subscriber = $payment->subscriber;
        $package = $payment->package
            ?? $subscriber->activeSubscription()?->package
            ?? $payment->subscription?->package;

        if ($package === null) {
            throw new \RuntimeException('No package linked to payment '.$payment->id.'.');
        }

        $start = $subscriber->activeSubscription()?->expires_at?->isFuture() === true
            ? $subscriber->activeSubscription()->expires_at
            : now();

        $subscription = Subscription::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'starts_at' => $start,
            'expires_at' => $start->copy()->add($package->duration_unit, $package->duration_value),
            'status' => 'active',
            'amount' => $payment->amount,
        ]);

        $payment->update(['subscription_id' => $subscription->id]);

        $subscriber->update(['status' => 'active']);

        $this->sendReceipt($payment, $subscription);

        return $subscription;
    }

    private function sendReceipt(Payment $payment, Subscription $subscription): void
    {
        $subscriber = $payment->subscriber;

        if ($subscriber === null || $subscriber->email === null || $subscriber->email === '') {
            return;
        }

        if ((int) Setting::get('email.receipts_enabled', 0) !== 1) {
            return;
        }

        try {
            Mail::to($subscriber->email)->send(new SubscriptionReceipt($payment));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function fail(Payment $payment): void
    {
        $payment->markAs(Payment::STATUS_FAILED);
    }
}
