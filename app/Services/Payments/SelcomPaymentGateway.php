<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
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
