<?php

namespace Tests\Feature;

use App\Jobs\ProvisionHotspotSubscription;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\Payments\PaymentGateway;
use App\Services\Portal\PortalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class ReconciliationTest extends TestCase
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
            'notes' => 'Reconciliation test',
        ]);
    }

    public function test_payments_reconcile_completes_portal_payment_with_missed_webhook(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $subscriber = $this->subscriber($user);
        PaymentMethod::create(['name' => 'M-Pesa', 'code' => 'mpesa', 'is_active' => true]);

        $portal = app(PortalService::class);
        ['payment' => $payment] = $portal->initiatePayment($subscriber, $package);

        $this->assertSame(Payment::STATUS_PENDING, $payment->status);

        // Simulate a webhook that was never delivered and a customer who never
        // polled again: the sweep must recover the payment.
        Payment::query()->whereKey($payment->id)->update(['updated_at' => now()->subMinutes(30)]);

        $this->artisan('payments:reconcile')->assertExitCode(0);

        $this->assertSame(Payment::STATUS_SUCCESS, $payment->refresh()->status);

        $this->assertDatabaseHas('subscriptions', [
            'subscriber_id' => $subscriber->id,
            'status' => 'active',
        ]);

        $this->assertTrue($payment->payload['sms_queued']);

        $voucher = $portal->voucherForPayment($payment);
        $this->assertNotNull($voucher, 'Portal side-effects must run after reconciliation.');
        $this->assertSame($payment->id, $voucher->payment_id);
    }

    public function test_payments_reconcile_marks_stale_payment_as_failed(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $subscriber = $this->subscriber($user);
        PaymentMethod::create(['name' => 'M-Pesa', 'code' => 'mpesa', 'is_active' => true]);

        $pending = Payment::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'method_id' => PaymentMethod::where('code', 'mpesa')->first()->id,
            'method_name' => 'M-Pesa',
            'reference' => 'TXN-STALE-1',
            'amount' => $package->price,
            'status' => Payment::STATUS_PENDING,
            'payload' => ['portal' => true, 'phone' => $subscriber->phone],
        ]);

        Payment::query()->whereKey($pending->id)->update(['updated_at' => now()->subMinutes(30)]);

        $this->app->instance(PaymentGateway::class, new class implements PaymentGateway {
            public function name(): string
            {
                return 'bad-gateway';
            }

            public function initiate(Payment $payment): array
            {
                return ['success' => true, 'reference' => $payment->reference];
            }

            public function verify(Payment $payment): string
            {
                return Payment::STATUS_FAILED;
            }

            public function verifyWebhook(Request $request): bool
            {
                return true;
            }

            public function tokenize(Payment $payment): ?string
            {
                return null;
            }

            public function recurringCharge(Payment $payment, string $token): array
            {
                return ['success' => true];
            }
        });

        $this->artisan('payments:reconcile')->assertExitCode(0);

        $this->assertSame(Payment::STATUS_FAILED, $pending->refresh()->status);
        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_reconcile_sessions_runs_clean_without_routers(): void
    {
        $this->artisan('reconcile:sessions')->assertExitCode(0);
    }

    public function test_provisioning_job_marks_failed_when_no_router(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $subscriber = $this->subscriber($user);

        $subscription = $subscriber->subscriptions()->create([
            'package_id' => $package->id,
            'starts_at' => now(),
            'expires_at' => now()->addDay(),
            'status' => 'active',
            'amount' => $package->price,
        ]);

        $job = new ProvisionHotspotSubscription($subscription->id);
        $job->handle(app(\App\Services\Mikrotik\HotspotService::class));

        $this->assertSame('failed', $subscription->refresh()->provision_status);
        $this->assertNotNull($subscription->last_provision_attempt_at);
    }
}