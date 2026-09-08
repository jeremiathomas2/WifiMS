<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Models\Subscription;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PaymentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AutoRenewSubscriptions extends Command
{
    protected $signature = 'billing:auto-renew';

    protected $description = 'Automatically renew consenting subscriptions that expire within the renewal window';

    public function handle(PaymentService $service, PaymentGateway $gateway): int
    {
        if (! (bool) config('payment.billing.auto_renew.enabled', true)) {
            $this->info('Auto-renew is disabled in configuration.');

            return self::SUCCESS;
        }

        $windowHours = (int) config('payment.billing.auto_renew.window_hours', 24);
        $maxAttempts = (int) config('payment.billing.auto_renew.max_attempts', 3);

        $due = Subscription::query()
            ->where('status', 'active')
            ->where('auto_renew', true)
            ->where('expires_at', '>', now())
            ->where('expires_at', '<=', now()->addHours($windowHours))
            ->whereHas('subscriber', fn ($q) => $q
                ->where('auto_renew_consent', true)
                ->whereNotNull('payment_token'))
            ->with(['subscriber', 'package'])
            ->get();

        $charged = 0;
        $skipped = 0;

        foreach ($due as $subscription) {
            if (! $this->eligible($subscription, $windowHours, $maxAttempts)) {
                $skipped++;

                continue;
            }

            try {
                $token = decrypt((string) $subscription->subscriber->payment_token);

                $renewal = Payment::create([
                    'subscriber_id' => $subscription->subscriber_id,
                    'subscription_id' => $subscription->id,
                    'package_id' => $subscription->package_id,
                    'method_id' => null,
                    'method_name' => 'Auto-renew',
                    'reference' => 'AUTO-'.strtoupper(Str::random(10)),
                    'amount' => $subscription->amount,
                    'status' => Payment::STATUS_PENDING,
                    'provider' => $gateway->name(),
                ]);

                $initiate = $gateway->recurringCharge($renewal, $token);

                if (! empty($initiate['order_id']) && $renewal->provider_ref === null) {
                    $renewal->update(['provider_ref' => $initiate['order_id']]);
                }

                $renewal->refresh();

                // Peek at the outcome immediately. If it is still pending, the
                // async callback (or payments:reconcile) resolves it later.
                $status = $gateway->verify($renewal);

                if ($status === Payment::STATUS_SUCCESS) {
                    $service->complete($renewal);
                    $charged++;
                } elseif ($status === Payment::STATUS_FAILED) {
                    $service->fail($renewal);
                    $skipped++;
                }
            } catch (\Throwable $e) {
                Log::warning('Auto-renewal failed', [
                    'subscription' => $subscription->id,
                    'error' => $e->getMessage(),
                ]);
                $skipped++;
            }
        }

        $this->info("Auto-renew: {$charged} renewed, {$skipped} skipped.");

        return self::SUCCESS;
    }

    /**
     * A subscription may only be charged when there is no in-flight renewal
     * sitting in the payment pipeline, and after a failure the retry budget
     * inside this renewal window has not been exhausted.
     */
    private function eligible(Subscription $subscription, int $windowHours, int $maxAttempts): bool
    {
        $inFlight = Payment::query()
            ->where('subscription_id', $subscription->id)
            ->where('status', Payment::STATUS_PENDING)
            ->exists();

        if ($inFlight) {
            return false;
        }

        $failedInWindow = Payment::query()
            ->where('subscription_id', $subscription->id)
            ->where('status', Payment::STATUS_FAILED)
            ->where('updated_at', '>', now()->subHours($windowHours))
            ->count();

        return $failedInWindow < $maxAttempts;
    }
}