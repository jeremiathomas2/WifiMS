<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\Subscription;
use App\Services\Portal\HotspotHandoff;
use App\Services\Portal\PortalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class HotspotCaptivePortalTest extends TestCase
{
    use RefreshDatabase;

    private function router(): Router
    {
        return Router::create([
            'name' => 'hEX',
            'vendor' => 'mikrotik',
            'ip_address' => '10.10.10.1',
            'api_port' => 8728,
            'api_ssl' => false,
            'username' => 'billing-api',
            'password' => 'secret',
            'status' => 'online',
        ]);
    }

    private function subscriber(): Subscriber
    {
        return Subscriber::create([
            'name' => 'Portal Client',
            'phone' => '+255712345678',
            'status' => 'active',
        ]);
    }

    public function test_handoff_only_accepts_registered_router_hosts(): void
    {
        $this->router();
        $handoff = app(HotspotHandoff::class);

        $this->assertSame(
            'http://10.10.10.1/login',
            $handoff->sanitizeLoginUrl('http://10.10.10.1/login?junk=1'),
        );
        $this->assertNull($handoff->sanitizeLoginUrl('http://evil.example/login'));
        $this->assertNull($handoff->sanitizeLoginUrl('javascript:alert(1)'));
    }

    public function test_voucher_endpoint_returns_credentials_to_the_router(): void
    {
        $this->router();
        $subscriber = $this->subscriber();

        $subscription = Subscription::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => Package::create([
                'name' => 'Daily',
                'price' => 2000,
                'duration_unit' => 'day',
                'duration_value' => 1,
                'is_active' => true,
            ])->id,
            'starts_at' => now(),
            'expires_at' => now()->addDay(),
            'status' => 'active',
            'amount' => 2000,
        ]);

        $this->mock(PortalService::class, function (Mockery\MockInterface $mock) use ($subscription): void {
            $mock->shouldReceive('connectWithVoucher')
                ->once()
                ->with('', 'A1B2C3')
                ->andReturn($subscription);
        });

        $response = $this->post('/hotspot/voucher', [
            'pin' => 'A1B2C3',
            'login_url' => 'http://10.10.10.1/login',
            'dst' => 'http://example.com/welcome',
            'popup' => 'false',
        ]);

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('http://10.10.10.1/login?', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->assertSame('u'.$subscriber->id, $query['username']);
        $this->assertSame(strtoupper(substr(md5($subscriber->phone), 0, 8)), $query['password']);
        $this->assertSame('http://example.com/welcome', $query['dst']);
    }

    public function test_voucher_errors_are_returned_to_the_captive_page(): void
    {
        $this->router();

        $this->mock(PortalService::class, function (Mockery\MockInterface $mock): void {
            $mock->shouldReceive('connectWithVoucher')
                ->once()
                ->andThrow(new RuntimeException('Invalid voucher PIN.'));
        });

        $response = $this->post('/hotspot/voucher', [
            'pin' => 'NOPE',
            'login_url' => 'http://10.10.10.1/login',
        ]);

        $response->assertRedirect();
        $this->assertStringContainsString('error=Invalid', $response->headers->get('Location'));
    }

    public function test_subscribe_endpoint_stores_router_context_with_payment(): void
    {
        $this->router();
        PaymentMethod::create(['name' => 'M-Pesa', 'code' => 'mpesa', 'is_active' => true]);

        $package = Package::create([
            'name' => 'Weekly',
            'price' => 8000,
            'duration_unit' => 'week',
            'duration_value' => 1,
            'speed_limit_mbps' => 10,
            'is_active' => true,
        ]);

        $this->post('/hotspot/subscribe', [
            'phone' => '+255712345678',
            'package_id' => $package->id,
            'login_url' => 'http://10.10.10.1/login',
            'dst' => 'http://example.com',
        ])->assertRedirect();

        $payment = Payment::query()->latest()->first();

        $this->assertNotNull($payment);
        $this->assertSame('http://10.10.10.1/login', $payment->payload['hotspot']['login_url']);
        $this->assertSame('http://example.com', $payment->payload['hotspot']['dst']);
        $this->assertTrue($payment->payload['portal']);
    }
}
