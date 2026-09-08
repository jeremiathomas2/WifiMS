<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PaymentService;
use App\Services\Payments\SelcomPaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebhookSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function package(): Package
    {
        return Package::create([
            'name' => 'Daily',
            'price' => 2000,
            'duration_unit' => 'day',
            'duration_value' => 1,
            'speed_limit_mbps' => 5,
            'device_limit' => 2,
            'is_active' => true,
        ]);
    }

    public function test_selcom_webhook_rejects_missing_or_invalid_signature(): void
    {
        config()->set('services.selcom.webhook_secret', 'secret');

        $gateway = new SelcomPaymentGateway;

        $unsigned = Request::create('/billing/payments/callback/1', 'POST', [], [], [], [], '{"status":"SUCCESS"}');
        $this->assertFalse($gateway->verifyWebhook($unsigned));

        $tampered = Request::create('/billing/payments/callback/1', 'POST', [], [], [], [], '{"status":"FAILED"}');
        $tampered->headers->set('X-Selcom-Signature', base64_encode(hash_hmac('sha256', '{"status":"SUCCESS"}', 'secret', true)));
        $this->assertFalse($gateway->verifyWebhook($tampered));
    }

    public function test_selcom_webhook_accepts_valid_hmac_signature(): void
    {
        config()->set('services.selcom.webhook_secret', 'secret');

        $payload = '{"status":"SUCCESS","reference":"TXN-1"}';
        $signature = base64_encode(hash_hmac('sha256', $payload, 'secret', true));

        $request = Request::create('/billing/payments/callback/1', 'POST', [], [], [], [], $payload);
        $request->headers->set('X-Selcom-Signature', $signature);

        $this->assertTrue((new SelcomPaymentGateway)->verifyWebhook($request));
    }

    public function test_selcom_webhook_fails_closed_without_secret(): void
    {
        config()->set('services.selcom.webhook_secret', null);
        config()->set('services.selcom.secret', null);

        $request = Request::create('/billing/payments/callback/1', 'POST', [], [], [], [], '{}');
        $request->headers->set('X-Selcom-Signature', 'anything');

        $this->assertFalse((new SelcomPaymentGateway)->verifyWebhook($request));
    }

    public function test_callback_endpoint_rejects_unsigned_webhook(): void
    {
        $this->app->instance(PaymentGateway::class, new SelcomPaymentGateway);

        $payment = Payment::create([
            'subscriber_id' => null,
            'method_id' => null,
            'method_name' => 'M-Pesa',
            'reference' => 'TXN-UNSIGNED-1',
            'amount' => 1000,
            'status' => Payment::STATUS_PENDING,
        ]);

        $this->post("/billing/payments/callback/{$payment->id}", ['status' => 'SUCCESS'])
            ->assertStatus(401)
            ->assertJson(['status' => 'error']);

        $this->assertSame(Payment::STATUS_PENDING, $payment->refresh()->status);
    }

    public function test_portal_status_requires_valid_access_token(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $method = PaymentMethod::create(['name' => 'M-Pesa', 'code' => 'mpesa', 'is_active' => true]);

        $subscriber = Subscriber::create([
            'name' => 'Token Guard',
            'phone' => '+255729000222',
            'status' => 'active',
            'created_by' => $user->id,
        ]);

        ['payment' => $payment] = app(\App\Services\Portal\PortalService::class)->initiatePayment($subscriber, $package);

        $this->get(route('portal.status', ['payment' => $payment->id]))
            ->assertForbidden();

        $this->get(route('portal.status', ['payment' => $payment->id, 'token' => 'not-the-token']))
            ->assertForbidden();

        $this->get(route('portal.status', [
            'payment' => $payment->id,
            'token' => $payment->payload['access_token'],
        ]))->assertOk();
    }

    public function test_fake_callback_still_completes_in_non_production(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $method = PaymentMethod::create(['name' => 'Airtel', 'code' => 'airtel']);
        $subscriber = Subscriber::create([
            'name' => 'Callback User',
            'phone' => '+255718000555',
            'status' => 'active',
            'created_by' => $user->id,
        ]);

        ['payment' => $payment] = app(PaymentService::class)->initiate($subscriber, $package, $method);

        $this->post("/billing/payments/callback/{$payment->id}")
            ->assertOk()
            ->assertJson(['status' => 'success']);

        $this->assertSame(Payment::STATUS_SUCCESS, $payment->refresh()->status);
        $this->assertDatabaseHas('subscriptions', ['subscriber_id' => $subscriber->id, 'status' => 'active']);
        Http::assertNothingSent();
    }
}