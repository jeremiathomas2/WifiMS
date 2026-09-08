<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Selcom Mobile aggregator driver (covers M-Pesa, Airtel, Tigo and other
 * channels behind a single API). Requires SELCOM_API_KEY / SELCOM_API_SECRET
 * plus SELCOM_BASE_URL. Falls back to throwing when credentials are missing so
 * it fails loudly in staging rather than silently.
 */
class SelcomPaymentGateway implements PaymentGateway
{
    private string $baseUrl;

    private string $apiKey;

    private string $apiSecret;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.selcom.base_url'), '/');
        $this->apiKey = (string) config('services.selcom.key');
        $this->apiSecret = (string) config('services.selcom.secret');
    }

    public function name(): string
    {
        return 'selcom';
    }

    public function initiate(Payment $payment): array
    {
        $token = $this->token();

        $payload = [
            'vendor' => (string) config('services.selcom.vendor', ''),
            'reference' => $payment->reference ?? (string) $payment->id,
            'amount' => (float) $payment->amount,
            'currency' => 'TZS',
            'buyer_email' => $payment->subscriber?->email,
            'buyer_name' => $payment->subscriber?->name,
            'buyer_phone' => $this->normalizePhone($payment->subscriber?->phone),
            'methods' => $payment->method?->code ?? 'mpesa',
            'no_of_items' => 1,
            'description' => 'WiFi subscription',
        ];

        $response = Http::withToken($token)
            ->timeout(20)
            ->post("{$this->baseUrl}/v1/checkout/create-order", $payload);

        if ($response->failed()) {
            Log::error('Selcom checkout failed', ['response' => $response->json()]);
            throw new RuntimeException('Payment initiation failed: '.$response->body());
        }

        $data = $response->json('data', []);

        return [
            'success' => true,
            'reference' => $data['reference'] ?? null,
            'order_id' => $data['order_id'] ?? null,
            'redirect' => $data['redirect_url'] ?? null,
            'message' => 'Checkout created successfully.',
        ];
    }

    public function verify(Payment $payment): string
    {
        $token = $this->token();

        $response = Http::withToken($token)
            ->timeout(20)
            ->get("{$this->baseUrl}/v1/checkout/query", [
                'order_id' => $payment->provider_ref,
            ]);

        if ($response->failed()) {
            return Payment::STATUS_FAILED;
        }

        return match ($response->json('data.status')) {
            'SUCCESS' => Payment::STATUS_SUCCESS,
            'FAILED' => Payment::STATUS_FAILED,
            default => Payment::STATUS_PENDING,
        };
    }

    /**
     * @throws RuntimeException When credentials are not configured.
     */
    /**
     * Verify the HMAC signature on an inbound Selcom notification.
     *
     * Fails closed: when no secret is configured (or the signature header is
     * absent) the webhook is rejected, so a misconfigured deployment can never
     * be tricked into "completing" a payment.
     */
    public function verifyWebhook(Request $request): bool
    {
        $secret = (string) (config('services.selcom.webhook_secret') ?: config('services.selcom.secret'));

        if ($secret === '') {
            Log::warning('Selcom webhook rejected: no webhook secret configured.');

            return false;
        }

        $signature = (string) ($request->header('X-Selcom-Signature') ?: $request->header('signature'));

        if ($signature === '') {
            return false;
        }

        $computed = base64_encode(hash_hmac('sha256', (string) $request->getContent(), $secret, true));

        return hash_equals($computed, $signature);
    }

    /**
     * Register the payer for recurring (auto-renewal) charges. The buyer's MNO
     * sends the customer a one-time consent prompt tied to these terms; after
     * they approve, Selcom returns the token we store for silent renewals.
     *
     * @throws RuntimeException When credentials are not configured.
     */
    public function tokenize(Payment $payment): ?string
    {
        $token = $this->token();
        $subscriber = $payment->subscriber;

        if ($subscriber === null) {
            return null;
        }

        $consentTerms = 'I consent to OnLink Net automatically charging my '
            .($payment->method?->name ?? 'mobile money account')
            .' for renewal of my WiFi subscription until I withdraw consent.';

        $response = Http::withToken($token)
            ->timeout(20)
            ->post("{$this->baseUrl}/v1/checkout/register-recurring", [
                'vendor' => (string) config('services.selcom.vendor', ''),
                'buyer_phone' => $this->normalizePhone($subscriber->phone),
                'buyer_name' => $subscriber->name,
                'buyer_email' => $subscriber->email,
                'methods' => $payment->method?->code ?? 'mpesa',
                'consent_terms' => $consentTerms,
            ]);

        if ($response->failed()) {
            Log::error('Selcom recurring registration failed', ['response' => $response->json()]);
            throw new RuntimeException('Recurring-billing registration failed: '.$response->body());
        }

        return $response->json('data.token');
    }

    /**
     * Place a silent renewal charge authorised by a previously registered
     * token. No customer interaction is required.
     *
     * @throws RuntimeException When credentials are not configured.
     */
    public function recurringCharge(Payment $payment, string $token): array
    {
        $auth = $this->token();

        $response = Http::withToken($auth)
            ->timeout(20)
            ->post("{$this->baseUrl}/v1/checkout/create-order", [
                'vendor' => (string) config('services.selcom.vendor', ''),
                'reference' => $payment->reference ?? (string) $payment->id,
                'amount' => (float) $payment->amount,
                'currency' => 'TZS',
                'recurring' => true,
                'token' => $token,
                'methods' => $payment->method?->code ?? 'mpesa',
                'no_of_items' => 1,
                'description' => 'WiFi subscription renewal',
            ]);

        if ($response->failed()) {
            Log::error('Selcom recurring charge failed', ['response' => $response->json()]);
            throw new RuntimeException('Recurring charge failed: '.$response->body());
        }

        $data = $response->json('data', []);

        return [
            'success' => true,
            'reference' => $data['reference'] ?? null,
            'order_id' => $data['order_id'] ?? null,
            'redirect' => $data['redirect_url'] ?? null,
            'message' => 'Recurring charge created successfully.',
        ];
    }

    private function token(): string
    {
        if ($this->apiKey === '' || $this->apiSecret === '' || $this->baseUrl === '') {
            throw new RuntimeException('Selcom credentials are not configured. Set SELCOM_BASE_URL, SELCOM_API_KEY and SELCOM_API_SECRET.');
        }

        $signature = hash('sha256', $this->apiSecret);

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Basic '.base64_encode($this->apiKey.':'.$signature),
                'Accept' => 'application/json',
            ])->timeout(20)->post("{$this->baseUrl}/v2/token");

            if ($response->failed()) {
                throw new RuntimeException('Selcom authentication failed.');
            }

            return $response->json('access_token');
        } catch (ConnectionException $e) {
            throw new RuntimeException('Could not reach Selcom gateway.', previous: $e);
        }
    }

    private function normalizePhone(?string $phone): ?string
    {
        if ($phone === null || $phone === '') {
            return null;
        }

        $digits = preg_replace('/\D/', '', $phone);

        if (strlen($digits) === 9) {
            return '255'.$digits;
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '0')) {
            return '255'.substr($digits, 1);
        }

        return $digits;
    }
}
