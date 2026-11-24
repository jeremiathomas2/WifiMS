<?php

namespace App\Services\Portal;

use App\Jobs\ProvisionHotspotSubscription;
use App\Jobs\SendVoucherSms;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Subscriber;
use App\Models\Subscription;
use App\Models\Voucher;
use App\Services\Mikrotik\HotspotService;
use App\Services\Payments\PaymentService;
use App\Services\Vouchers\VoucherService;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PortalService
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly VoucherService $vouchers,
        private readonly HotspotService $hotspot,
    ) {
    }

    public function findOrCreateSubscriber(string $phone): Subscriber
    {
        if (str_starts_with($phone, 'guest-')) {
            return Subscriber::firstOrCreate(
                ['phone' => $phone],
                [
                    'name' => 'Guest (Voucher)',
                    'phone' => $phone,
                    'status' => 'active',
                    'device_limit' => 1,
                    'notes' => 'Created via customer portal voucher',
                ]
            );
        }

        $phone = $this->normalizePhone($phone);

        $subscriber = Subscriber::query()->where('phone', $phone)->first();

        if ($subscriber !== null) {
            return $subscriber;
        }

        return Subscriber::create([
            'name' => 'Client '.$phone,
            'phone' => $phone,
            'status' => 'active',
            'device_limit' => 1,
            'notes' => 'Created via customer portal',
        ]);
    }

    /**
     * Create a pending payment and initiate the mobile-money push flow.
     *
     * When $autoRenew is true the payer opts into automatic renewal: after the
     * first payment succeeds, a recurring-billing token is registered with the
     * gateway and kept on the subscriber for silent renewal charges.
     *
     * @return array{payment: Payment, initiate: array<string, mixed>}
     */
    public function initiatePayment(
        Subscriber $subscriber,
        Package $package,
        bool $autoRenew = false,
        array $hotspotContext = [],
    ): array {
        $method = PaymentMethod::query()
            ->where('is_active', true)
            ->where('code', 'mpesa')
            ->first()
            ?? PaymentMethod::query()->where('is_active', true)->first();

        if ($method === null) {
            throw new RuntimeException('No active payment method is configured.');
        }

        ['payment' => $payment, 'initiate' => $initiate] = $this->payments->initiate($subscriber, $package, $method);

        $payload = [
            'portal' => true,
            'phone' => $subscriber->phone,
            'sms_queued' => false,
            'access_token' => $this->makeAccessToken(),
            'auto_renew' => $autoRenew,
        ];

        // RouterOS captive-portal context travels with the payment so a
        // browser-driven completion can hand credentials straight back to
        // the hotspot login page instead of stopping at the app portal.
        if ($hotspotContext !== []) {
            $payload['hotspot'] = $hotspotContext;
        }

        $payment->update(['payload' => $payload]);

        return ['payment' => $payment, 'initiate' => $initiate];
    }

    /**
     * Read (or lazily mint) the short-lived access token that authorizes the
     * payment-status polling endpoint for this portal payment.
     */
    public function accessTokenFor(Payment $payment): string
    {
        $payload = $payment->payload ?? [];

        if (isset($payload['access_token']) && $payload['access_token'] !== '') {
            return (string) $payload['access_token'];
        }

        $token = $this->makeAccessToken();
        $payment->update(['payload' => array_merge($payload, ['access_token' => $token])]);

        return $token;
    }

    private function makeAccessToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * For a successful portal payment: generate the fallback voucher, queue the
     * SMS with the pin, and provision the hotspot user. Idempotent — the
     * sms_queued flag prevents duplicate SMS/finding, and provisioning is safe
     * to re-run because it reconciles an idempotent router user name. Pass
     * $provisionNow for browser-driven captive-portal completions, where the
     * user must exist on the router before redirecting back to it.
     */
    public function handlePaymentSuccess(
        Payment $payment,
        Subscription $subscription,
        bool $provisionNow = false,
    ): ?Voucher {
        if (($payment->payload['portal'] ?? false) !== true) {
            return null;
        }

        if ($payment->status !== Payment::STATUS_SUCCESS) {
            return null;
        }

        $voucher = $this->voucherForPayment($payment);

        if ($voucher === null) {
            $package = $payment->package ?? $subscription->package;

            if ($package !== null) {
                $voucher = $this->vouchers->generateSingle($package, 'Mobile pay '.$payment->reference, $payment->id);
            }
        }

        $payload = $payment->payload ?? [];

        if (($payload['sms_queued'] ?? false) !== true) {
            dispatch(new SendVoucherSms($payment->id, $subscription->id, $voucher?->id));
            $payment->update([
                'payload' => array_merge($payload, ['sms_queued' => true]),
            ]);
        }

        // The captive-portal flow redirects the browser back to RouterOS
        // immediately after success, so the hotspot user must exist before
        // that redirect. Queue processing is still used everywhere else; the
        // job is idempotent if it also runs later.
        if ($provisionNow) {
            $this->hotspot->provision($subscription);
        } else {
            dispatch(new ProvisionHotspotSubscription($subscription->id));
        }

        if (($payload['auto_renew'] ?? false) === true) {
            $this->registerAutoRenew($payment, $subscription);
        }

        return $voucher;
    }

    /**
     * Register the recurring-billing token with the gateway and record the
     * subscriber's consent. Called only after the very first payment succeeds,
     * so the consent is tied to a real transaction. A tokenization failure does
     * not fail the current purchase — it only disables future auto-renewal.
     */
    private function registerAutoRenew(Payment $payment, Subscription $subscription): void
    {
        $subscriber = $payment->subscriber;

        if ($subscriber === null) {
            return;
        }

        try {
            $token = $this->payments->gateway()->tokenize($payment);

            if ($token === null || $token === '') {
                Log::warning('Auto-renew skipped: gateway returned no token.', ['subscriber' => $subscriber->id]);

                return;
            }

            $subscription->update(['auto_renew' => true]);
            $subscriber->update([
                'auto_renew_consent' => true,
                'payment_token' => encrypt($token),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Auto-renew registration failed; renewals disabled.', [
                'subscriber' => $subscriber->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Redeem a voucher pin for a subscriber and provision the hotspot user.
     *
     * @throws \RuntimeException When the pin is invalid or already used.
     */
    public function connectWithVoucher(string $phone, string $pin): Subscription
    {
        if (trim($phone) === '') {
            $phone = 'guest-'.strtoupper(substr(md5(strtoupper($pin)), 0, 12));
        }

        $subscriber = $this->findOrCreateSubscriber($phone);

        $subscription = $this->vouchers->redeem($pin, $subscriber);

        $this->hotspot->provision($subscription);

        return $subscription;
    }

    public function voucherForPayment(Payment $payment): ?Voucher
    {
        return Voucher::query()
            ->where('payment_id', $payment->id)
            ->orWhere('notes', 'Mobile pay '.$payment->reference)
            ->first();
    }

    /**
     * @return array{username: string, password: string}
     */
    public function connectionDetails(Subscriber $subscriber): array
    {
        return [
            'username' => $this->hotspot->usernameFor($subscriber),
            'password' => $this->hotspot->passwordFor($subscriber),
        ];
    }

    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) === 9 && str_starts_with($digits, '7')) {
            return '255'.$digits;
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '0')) {
            return '255'.substr($digits, 1);
        }

        if (strlen($digits) === 12 && str_starts_with($digits, '2557')) {
            return $digits;
        }

        return $digits;
    }
}
