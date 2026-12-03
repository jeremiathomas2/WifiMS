<?php

namespace App\Services\Payments;

use App\Jobs\SendReceiptEmail;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Subscriber;
use App\Models\Subscription;
use App\Services\Notifications\InAppNotificationService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(private readonly PaymentGateway $gateway)
    {
    }

    public function gateway(): PaymentGateway
    {
        return $this->gateway;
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

        // Persist the provider's order id immediately so the payments:reconcile
        // sweep can query the gateway even if a webhook is never delivered.
        if (! empty($initiate['order_id']) && $payment->provider_ref === null) {
            $payment->update(['provider_ref' => $initiate['order_id']]);
        }

        $payment->refresh();

        return ['payment' => $payment, 'initiate' => $initiate];
    }

    /**
     * Mark a payment successful and provision the subscription. The new plan
     * starts from the moment of payment (extending any still-active plan).
     *
     * Idempotent and ACID-safe:
     *  - The status claim is a single atomic UPDATE, so racing webhook/poll
     *    callers can never double-provision.
     *  - The subscription + status flip + subscriber update commit atomically
     *    inside a transaction (with a row lock for isolation).
     *  - Read side-effects (receipts, provisioning) run only after commit.
     */
    public function complete(Payment $payment): Subscription
    {
        $completedNow = false;

        $subscription = DB::transaction(function () use ($payment, &$completedNow): Subscription {
            /** @var Payment|null $locked */
            $locked = Payment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                throw new \RuntimeException('Payment not found.');
            }

            // Already completed (by a concurrent callback/poll): return existing.
            if ($locked->status === Payment::STATUS_SUCCESS && $locked->subscription !== null) {
                return $locked->subscription->load('package');
            }

            if (!$locked->claimForProcessing()) {
                throw new \RuntimeException('Payment was already processed by another request.');
            }

            $completedNow = true;

            $subscriber = $locked->subscriber;

            if ($subscriber === null) {
                throw new \RuntimeException('No subscriber linked to payment '.$locked->id.'.');
            }

            $package = $locked->package
                ?? $subscriber->activeSubscription()?->package
                ?? $locked->subscription?->package;

            if ($package === null) {
                throw new \RuntimeException('No package linked to payment '.$locked->id.'.');
            }

            $start = $subscriber->activeSubscription()?->expires_at?->isFuture() === true
                ? $subscriber->activeSubscription()->expires_at
                : now();

            // A renewal payment carries a subscription_id: extend that very
            // subscription in place (stacking on its expiry) instead of
            // stacking a second active row.
            $renewing = $locked->subscription;

            if ($renewing !== null && $renewing->isActive()) {
                $renewing->update([
                    'expires_at' => $renewing->expires_at->copy()->add($package->duration_unit, $package->duration_value),
                ]);

                $subscription = $renewing->refresh();
            } else {
                $subscription = Subscription::create([
                    'subscriber_id' => $subscriber->id,
                    'package_id' => $package->id,
                    'starts_at' => $start,
                    'expires_at' => $start->copy()->add($package->duration_unit, $package->duration_value),
                    'status' => 'active',
                    'amount' => $locked->amount,
                ]);
            }

            $locked->update(['subscription_id' => $subscription->id]);

            $subscriber->update(['status' => 'active']);

            return $subscription;
        });

        // Side effects are dispatched only after the transaction has committed,
        // so a crash never leaves a "paid but not provisioned" subscriber with
        // an inconsistent DB state. The queue worker performs them; the
        // payments:reconcile sweep recovers payments whose jobs were never
        // enqueued (e.g. worker down at commit time).
        $payment->refresh();

        if ($completedNow) {
            app(InAppNotificationService::class)->notifyRoles(
                'payment_received',
                'Payment received',
                Money::format($payment->amount).' from '.($payment->subscriber?->name ?? 'a subscriber').' via '.($payment->method_name ?? 'payment gateway').'.',
                route('billing.payments', ['search' => $payment->reference]),
                'success',
            );
        }

        dispatch(new SendReceiptEmail($payment->id));

        return $subscription;
    }

    public function fail(Payment $payment): void
    {
        $payment->markAs(Payment::STATUS_FAILED);
    }
}
