<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Subscriber;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Payments\PaymentService;
use App\Services\Portal\PortalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoRenewTest extends TestCase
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

    private function subscriber(User $user): Subscriber
    {
        return Subscriber::create([
            'name' => 'Test Subscriber',
            'phone' => '255714555666',
            'user_id' => $user->id,
            'status' => 'active',
            'device_limit' => 1,
            'notes' => 'Auto-renew test',
        ]);
    }

    public function test_consented_portal_payment_registers_recurring_token(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $subscriber = $this->subscriber($user);
        PaymentMethod::create(['name' => 'M-Pesa', 'code' => 'mpesa', 'is_active' => true]);

        $portal = app(PortalService::class);
        ['payment' => $payment] = $portal->initiatePayment($subscriber, $package, true);

        $this->assertTrue($payment->payload['auto_renew']);

        $service = app(PaymentService::class);
        $subscription = $service->complete($payment);
        $portal->handlePaymentSuccess($payment, $subscription);

        $this->assertTrue($subscription->refresh()->auto_renew);
        $this->assertTrue($subscriber->refresh()->auto_renew_consent);
        $this->assertNotNull($subscriber->payment_token);
        $this->assertSame('FAKE-RECURRING-', substr(decrypt($subscriber->payment_token), 0, 15));
    }

    public function test_auto_renew_charges_and_extends_expiring_subscription(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $subscriber = $this->subscriber($user);
        PaymentMethod::create(['name' => 'M-Pesa', 'code' => 'mpesa', 'is_active' => true]);

        $subscription = Subscription::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'starts_at' => now()->subDays(1),
            'expires_at' => now()->addHours(6),
            'status' => 'active',
            'amount' => $package->price,
            'auto_renew' => true,
        ]);

        $subscriber->update([
            'auto_renew_consent' => true,
            'payment_token' => encrypt('FAKE-RECURRING-TOKEN'),
        ]);

        $this->artisan('billing:auto-renew')->assertExitCode(0);

        // The renewal payment completes and the subscription is extended
        // (stacked on top of the original expiry, not restarted from now).
        $renewal = Payment::query()
            ->where('subscription_id', $subscription->id)
            ->where('method_name', 'Auto-renew')
            ->first();

        $this->assertNotNull($renewal);
        $this->assertSame(Payment::STATUS_SUCCESS, $renewal->status);
        $this->assertSame('success', $renewal->status);

        $this->assertSame(
            $subscription->expires_at->copy()->addDay()->timestamp,
            $subscription->refresh()->expires_at->timestamp,
        );
        $this->assertSame('active', $subscription->status);
    }

    public function test_auto_renew_honors_max_attempts_after_failures(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $subscriber = $this->subscriber($user);

        $subscription = Subscription::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'starts_at' => now()->subDays(1),
            'expires_at' => now()->addHours(6),
            'status' => 'active',
            'amount' => $package->price,
            'auto_renew' => true,
        ]);

        $subscriber->update([
            'auto_renew_consent' => true,
            'payment_token' => encrypt('FAKE-RECURRING-TOKEN'),
        ]);

        // Three failed attempts inside the window already -> budget exhausted.
        for ($i = 0; $i < 3; $i++) {
            Payment::create([
                'subscriber_id' => $subscriber->id,
                'subscription_id' => $subscription->id,
                'package_id' => $package->id,
                'method_name' => 'Auto-renew',
                'reference' => 'FAIL-'.$i,
                'amount' => $package->price,
                'status' => Payment::STATUS_FAILED,
                'provider' => 'fake',
            ]);
        }

        $this->artisan('billing:auto-renew')->assertExitCode(0);

        $this->assertSame(3, Payment::query()
            ->where('subscription_id', $subscription->id)
            ->where('method_name', 'Auto-renew')
            ->count());
        $this->assertSame('active', $subscription->refresh()->status);
    }

    public function test_auto_renew_skips_when_renewal_already_in_flight(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $subscriber = $this->subscriber($user);

        $subscription = Subscription::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'starts_at' => now()->subDays(1),
            'expires_at' => now()->addHours(6),
            'status' => 'active',
            'amount' => $package->price,
            'auto_renew' => true,
        ]);

        $subscriber->update([
            'auto_renew_consent' => true,
            'payment_token' => encrypt('FAKE-RECURRING-TOKEN'),
        ]);

        Payment::create([
            'subscriber_id' => $subscriber->id,
            'subscription_id' => $subscription->id,
            'package_id' => $package->id,
            'method_name' => 'Auto-renew',
            'reference' => 'IN-FLIGHT',
            'amount' => $package->price,
            'status' => Payment::STATUS_PENDING,
            'provider' => 'fake',
        ]);

        $this->artisan('billing:auto-renew')->assertExitCode(0);

        $this->assertSame(1, Payment::query()
            ->where('subscription_id', $subscription->id)
            ->count());
    }

    public function test_expire_keeps_subscription_alive_during_grace_renewal(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $subscriber = $this->subscriber($user);

        $subscription = Subscription::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'starts_at' => now()->subDays(2),
            'expires_at' => now()->subHour(),
            'status' => 'active',
            'amount' => $package->price,
            'auto_renew' => true,
        ]);

        // A renewal is currently being charged: keep the subscriber online.
        Payment::create([
            'subscriber_id' => $subscriber->id,
            'subscription_id' => $subscription->id,
            'package_id' => $package->id,
            'method_name' => 'Auto-renew',
            'reference' => 'PENDING-RENEWAL',
            'amount' => $package->price,
            'status' => Payment::STATUS_PENDING,
            'provider' => 'fake',
            'created_at' => now()->subMinutes(10),
        ]);

        $this->artisan('subscriber:expire')->assertExitCode(0);

        $this->assertSame('active', $subscription->refresh()->status);
    }

    public function test_auto_renew_admin_page_renders(): void
    {
        $user = $this->admin();
        $subscriber = $this->subscriber($user);
        $package = $this->package();

        Subscription::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'starts_at' => now(),
            'expires_at' => now()->addDay(),
            'status' => 'active',
            'amount' => $package->price,
            'auto_renew' => true,
        ]);

        $subscriber->update([
            'auto_renew_consent' => true,
            'payment_token' => encrypt('FAKE-RECURRING-TOKEN'),
        ]);

        $this->actingAs($user)
            ->get(route('billing.auto-renew'))
            ->assertOk()
            ->assertSee('Auto-renew Subscriptions');
    }
}