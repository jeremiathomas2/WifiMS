<?php

namespace App\Services\Portal;

use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\Subscription;
use App\Models\Voucher;
use App\Services\Mikrotik\HotspotService;
use App\Services\Notifications\SmsService;
use App\Services\Payments\PaymentService;
use App\Services\Vouchers\VoucherService;
use RuntimeException;

class PortalService
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly VoucherService $vouchers,
        private readonly HotspotService $hotspot,
        private readonly SmsService $sms,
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
     * @return array{payment: Payment, initiate: array<string, mixed>}
     */
    public function initiatePayment(Subscriber $subscriber, Package $package): array
    {
        $method = PaymentMethod::query()
            ->where('is_active', true)
            ->where('code', 'mpesa')
            ->first()
            ?? PaymentMethod::query()->where('is_active', true)->first();

        if ($method === null) {
            throw new RuntimeException('No active payment method is configured.');
        }

        ['payment' => $payment, 'initiate' => $initiate] = $this->payments->initiate($subscriber, $package, $method);

        $payment->update([
            'payload' => [
                'portal' => true,
                'phone' => $subscriber->phone,
                'sms_sent' => false,
            ],
        ]);

        return ['payment' => $payment, 'initiate' => $initiate];
    }

    /**
     * For a successful portal payment: generate the fallback voucher, send the
     * SMS with the pin, and provision the hotspot user. Idempotent.
     */
    public function handlePaymentSuccess(Payment $payment, Subscription $subscription): ?Voucher
    {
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
                $voucher = $this->vouchers->generateSingle($package, 'Mobile pay '.$payment->reference);
            }
        }

        $payload = $payment->payload ?? [];

        if (($payload['sms_sent'] ?? false) !== true) {
            $this->sendVoucherSms($payment, $subscription, $voucher);
            $payment->update([
                'payload' => array_merge($payload, ['sms_sent' => true]),
            ]);
        }

        $this->hotspot->provision($subscription);

        return $voucher;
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
            ->where('notes', 'Mobile pay '.$payment->reference)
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

    private function sendVoucherSms(Payment $payment, Subscription $subscription, ?Voucher $voucher): void
    {
        $subscriber = $payment->subscriber;

        if ($subscriber === null) {
            return;
        }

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
            $subscription->expires_at->format('M d, H:i'),
        );

        $this->sms->send($subscriber->phone, $message);
    }
}
