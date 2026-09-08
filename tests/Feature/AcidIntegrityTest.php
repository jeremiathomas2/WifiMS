<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Refund;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\Voucher;
use App\Services\Payments\PaymentService;
use App\Services\Portal\PortalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcidIntegrityTest extends TestCase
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
            'name' => 'ACID User',
            'phone' => '+255729000111',
            'status' => 'active',
            'created_by' => $user->id,
        ]);
    }

    private function pendingPayment(Subscriber $subscriber, Package $package): Payment
    {
        $method = PaymentMethod::create(['name' => 'M-Pesa', 'code' => 'mpesa', 'is_active' => true]);

        ['payment' => $payment] = app(PaymentService::class)->initiate($subscriber, $package, $method);

        return $payment;
    }

    public function test_claim_for_processing_is_atomic_between_two_model_instances(): void
    {
        $user = $this->admin();
        $subscriber = $this->subscriber($user);
        $payment = $this->pendingPayment($subscriber, $this->package());

        $first = Payment::findOrFail($payment->id);
        $second = Payment::findOrFail($payment->id);

        $this->assertTrue($first->claimForProcessing());
        $this->assertFalse($second->claimForProcessing());

        $payment->refresh();

        $this->assertSame(Payment::STATUS_SUCCESS, $payment->status);
        $this->assertNotNull($payment->paid_at);
    }

    public function test_complete_is_idempotent_and_never_double_provisions(): void
    {
        $user = $this->admin();
        $subscriber = $this->subscriber($user);
        $package = $this->package();
        $payment = $this->pendingPayment($subscriber, $package);

        $service = app(PaymentService::class);

        $first = $service->complete($payment);
        $second = $service->complete($payment->refresh());

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('subscriptions', 1);
        $this->assertSame(Payment::STATUS_SUCCESS, $payment->refresh()->status);
        $this->assertSame('active', $first->status);
    }

    public function test_complete_extends_from_current_expiry_when_active(): void
    {
        $user = $this->admin();
        $subscriber = $this->subscriber($user);
        $package = Package::create([
            'name' => 'Weekly',
            'price' => 8000,
            'duration_unit' => 'week',
            'duration_value' => 1,
            'is_active' => true,
        ]);

        \App\Models\Subscription::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addWeek(),
            'status' => 'active',
            'amount' => 8000,
        ]);

        $payment = $this->pendingPayment($subscriber, $package);

        $subscription = app(PaymentService::class)->complete($payment);

        $this->assertTrue($subscription->expires_at->gt(now()->addWeek()->addDays(6)));
        $this->assertSame(2, $subscriber->subscriptions()->count());
    }

    public function test_complete_rolls_back_entire_transaction_on_invalid_state(): void
    {
        $user = $this->admin();
        $subscriber = $this->subscriber($user);
        $package = $this->package();
        $method = PaymentMethod::create(['name' => 'M-Pesa', 'code' => 'mpesa', 'is_active' => true]);

        $payment = Payment::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'method_id' => $method->id,
            'method_name' => $method->name,
            'reference' => 'TXN-NOPACKAGE-1',
            'amount' => $package->price,
            'status' => Payment::STATUS_PENDING,
        ]);

        // Unlink the package: complete() must fail as a unit and leave the
        // payment pending (no partial state).
        $payment->update(['package_id' => null]);
        $package->delete();

        try {
            app(PaymentService::class)->complete($payment->refresh());
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (\RuntimeException) {
            // expected
        }

        $this->assertSame(Payment::STATUS_PENDING, $payment->refresh()->status);
        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_refund_approval_revokes_voucher_and_voids_subscription(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $subscriber = $this->subscriber($user);
        PaymentMethod::create(['name' => 'M-Pesa', 'code' => 'mpesa', 'is_active' => true]);

        $portal = app(PortalService::class);
        ['payment' => $payment] = $portal->initiatePayment($subscriber, $package);

        $service = app(PaymentService::class);
        $subscription = $service->complete($payment);
        $portal->handlePaymentSuccess($payment, $subscription);

        $voucher = Voucher::query()->where('payment_id', $payment->id)->first();
        $this->assertNotNull($voucher, 'A voucher should be linked to the payment.');
        $this->assertSame('unused', $voucher->status);

        $this->actingAs($user)->post('/billing/refunds', [
            'payment_id' => $payment->id,
            'amount' => $package->price,
            'reason' => 'Service closure',
        ])->assertRedirect('/billing/refunds');

        $refund = Refund::query()->where('payment_id', $payment->id)->firstOrFail();

        $this->actingAs($user)->post("/billing/refunds/{$refund->id}/approve")->assertRedirect('/billing/refunds');

        $this->assertSame(Payment::STATUS_REFUNDED, $payment->refresh()->status);
        $this->assertSame('revoked', $voucher->refresh()->status);
        $this->assertSame('void', $subscription->refresh()->status);
        $this->assertSame('approved', $refund->refresh()->status);
    }

    public function test_refund_cannot_exceed_paid_amount(): void
    {
        $user = $this->admin();

        $payment = Payment::create([
            'subscriber_id' => null,
            'method_id' => null,
            'method_name' => 'Cash',
            'reference' => 'TXN-CAP-1',
            'amount' => 2000,
            'status' => Payment::STATUS_SUCCESS,
            'paid_at' => now(),
        ]);

        $this->actingAs($user)->post('/billing/refunds', [
            'payment_id' => $payment->id,
            'amount' => 3000,
            'reason' => 'Too much',
        ])->assertSessionHasErrors('refund');

        $this->assertDatabaseCount('refunds', 0);
    }

    public function test_double_refund_request_is_rejected(): void
    {
        $user = $this->admin();

        $payment = Payment::create([
            'subscriber_id' => null,
            'method_id' => null,
            'method_name' => 'Cash',
            'reference' => 'TXN-2X-1',
            'amount' => 1500,
            'status' => Payment::STATUS_SUCCESS,
            'paid_at' => now(),
        ]);

        Refund::create([
            'payment_id' => $payment->id,
            'amount' => 500,
            'reason' => 'First request',
            'status' => 'pending',
        ]);

        $this->actingAs($user)->post('/billing/refunds', [
            'payment_id' => $payment->id,
            'amount' => 500,
            'reason' => 'Second request',
        ])->assertSessionHasErrors('refund');

        $this->assertDatabaseCount('refunds', 1);
    }

    public function test_approve_is_atomic_and_cannot_be_double_applied(): void
    {
        $user = $this->admin();

        $payment = Payment::create([
            'subscriber_id' => null,
            'method_id' => null,
            'method_name' => 'Cash',
            'reference' => 'TXN-ATOMIC-1',
            'amount' => 1000,
            'status' => Payment::STATUS_SUCCESS,
            'paid_at' => now(),
        ]);

        $refund = Refund::create([
            'payment_id' => $payment->id,
            'amount' => 500,
            'reason' => 'Atomic approval',
            'status' => 'pending',
        ]);

        $this->actingAs($user)->post("/billing/refunds/{$refund->id}/approve")->assertRedirect('/billing/refunds');
        $this->assertSame('approved', $refund->refresh()->status);

        $this->actingAs($user)->post("/billing/refunds/{$refund->id}/approve")
            ->assertSessionHasErrors('refund');

        $this->assertSame('approved', $refund->refresh()->status);
        $this->assertSame(Payment::STATUS_REFUNDED, $payment->refresh()->status);
    }
}