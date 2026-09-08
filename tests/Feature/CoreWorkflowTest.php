<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Subscriber;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Payments\FakePaymentGateway;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PaymentService;
use App\Services\Vouchers\VoucherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoreWorkflowTest extends TestCase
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

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/auth/login');
    }

    public function test_login_page_renders(): void
    {
        $this->get('/auth/login')->assertStatus(200);
    }

    public function test_dashboard_loads_with_stats(): void
    {
        $user = $this->admin();

        $this->actingAs($user)->get('/dashboard')->assertStatus(200);
    }

    public function test_sidebar_links_functional_pages(): void
    {
        $user = $this->admin();
        Subscriber::create([
            'name' => 'Badge User',
            'phone' => '+255721000888',
            'status' => 'active',
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Refunds')
            ->assertSee('DHCP Leases')
            ->assertSee('Hotspot Servers')
            ->assertSee('Interfaces')
            ->assertSee('Change Password')
            ->assertSee('Backup & Restore', false)
            ->assertSee('Signal Monitor');
    }

    public function test_subscriber_can_be_created(): void
    {
        $user = $this->admin();

        $this->actingAs($user)->post('/subscribers', [
            'name' => 'John Mwenda',
            'phone' => '+255712000111',
            'email' => 'john@example.com',
            'status' => 'active',
            'device_limit' => 1,
        ])->assertRedirect('/subscribers');

        $this->assertDatabaseHas('subscribers', ['name' => 'John Mwenda']);
    }

    public function test_package_can_be_created(): void
    {
        $user = $this->admin();

        $this->actingAs($user)->post('/subscriptions/packages', [
            'name' => 'Weekly',
            'price' => 8000,
            'duration_unit' => 'week',
            'duration_value' => 1,
            'device_limit' => 3,
        ])->assertRedirect('/subscriptions/packages');

        $this->assertDatabaseHas('packages', ['name' => 'Weekly', 'price' => 8000]);
    }

    public function test_created_package_appears_on_customer_portal(): void
    {
        $user = $this->admin();

        $this->actingAs($user)->post('/subscriptions/packages', [
            'name' => 'Portal Plan',
            'price' => 1500,
            'duration_unit' => 'day',
            'duration_value' => 1,
        ])->assertRedirect('/subscriptions/packages');

        $package = Package::where('name', 'Portal Plan')->first();

        $this->assertTrue((bool) $package->is_active);
        $this->get('/portal')->assertOk()->assertSee('Portal Plan');
    }

    public function test_package_toggle_controls_portal_visibility(): void
    {
        $user = $this->admin();
        $package = $this->package();

        $this->actingAs($user)
            ->post("/subscriptions/packages/{$package->id}/toggle")
            ->assertRedirect('/subscriptions/packages');

        $this->assertFalse((bool) $package->refresh()->is_active);
        $this->get('/portal')->assertOk()->assertSee('No packages are available right now', false);

        $this->actingAs($user)
            ->post("/subscriptions/packages/{$package->id}/toggle");

        $this->assertTrue((bool) $package->refresh()->is_active);
        $this->get('/portal')->assertOk()->assertSee($package->name);
    }

    public function test_package_update_route_updates_package(): void
    {
        $user = $this->admin();
        $package = $this->package();

        $this->actingAs($user)->put("/subscriptions/packages/{$package->id}", [
            'name' => 'Daily Plus',
            'price' => 2500,
            'duration_unit' => 'day',
            'duration_value' => 1,
            'speed_limit_mbps' => 10,
            'device_limit' => 3,
            'is_active' => '0',
            'is_featured' => '1',
        ])->assertRedirect('/subscriptions/packages');

        $package->refresh();

        $this->assertSame('Daily Plus', $package->name);
        $this->assertEquals(2500, (float) $package->price);
        $this->assertSame(10.0, (float) $package->speed_limit_mbps);
        $this->assertSame(3, $package->device_limit);
        $this->assertFalse((bool) $package->is_active);
        $this->assertTrue((bool) $package->is_featured);
        $this->get('/portal')->assertOk()->assertSee('No packages are available right now', false);
    }

    public function test_packages_page_renders_view_switcher_and_edit_controls(): void
    {
        $user = $this->admin();
        $package = $this->package();

        $this->actingAs($user)
            ->get('/subscriptions/packages')
            ->assertOk()
            ->assertSee('view-switch', false)
            ->assertSee('setPackagesView', false)
            ->assertSee('openEditPackageModal', false)
            ->assertSee('packagesListView', false)
            ->assertSee('packageTableSearch', false)
            ->assertSee('packageStatusFilter', false)
            ->assertSee('data-sort="price"', false)
            ->assertSee($package->name);
    }

    public function test_voucher_batch_generation_and_redemption(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $subscriber = Subscriber::create([
            'name' => 'Amina',
            'phone' => '+255713000222',
            'status' => 'active',
            'created_by' => $user->id,
        ]);

        $service = app(VoucherService::class);

        $batch = $service->generateBatch('Test Batch', 5, $package);

        $this->assertSame(5, $batch->vouchers()->count());

        $voucher = $batch->vouchers()->first();
        $subscription = $service->redeem($voucher->pin, $subscriber);

        $this->assertTrue($subscription->isActive());
        $this->assertSame('used', $voucher->refresh()->status);
    }

    public function test_fake_gateway_purchase_creates_subscription(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $subscriber = Subscriber::create([
            'name' => 'Peter',
            'phone' => '+255714000333',
            'status' => 'active',
            'created_by' => $user->id,
        ]);
        $method = PaymentMethod::create(['name' => 'M-Pesa', 'code' => 'mpesa']);

        $this->app->instance(PaymentGateway::class, new FakePaymentGateway);

        $paymentService = app(PaymentService::class);
        ['payment' => $payment] = $paymentService->initiate($subscriber, $package, $method);

        $this->assertSame(Payment::STATUS_PENDING, $payment->refresh()->status);

        $subscription = $paymentService->complete($payment);

        $this->assertDatabaseHas('subscriptions', [
            'id' => $subscription->id,
            'status' => 'active',
            'package_id' => $package->id,
        ]);
        $this->assertSame(Payment::STATUS_SUCCESS, $payment->refresh()->status);
    }

    public function test_expiry_command_marks_overdue_subscriptions(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $subscriber = Subscriber::create([
            'name' => 'Rehema',
            'phone' => '+255715000444',
            'status' => 'active',
            'created_by' => $user->id,
        ]);

        Subscription::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'starts_at' => now()->subDays(2),
            'expires_at' => now()->subDay(),
            'status' => 'active',
            'amount' => 2000,
        ]);

        $this->artisan('subscriber:expire')->assertSuccessful();

        $this->assertDatabaseHas('subscriptions', ['status' => 'expired']);
        $this->assertSame('expired', $subscriber->refresh()->status);
    }

    public function test_refund_requires_successful_payment(): void
    {
        $user = $this->admin();

        $payment = Payment::create([
            'subscriber_id' => null,
            'method_id' => null,
            'method_name' => 'Cash',
            'reference' => 'TXN-TEST-1',
            'amount' => 1000,
            'status' => Payment::STATUS_SUCCESS,
            'paid_at' => now(),
        ]);

        $this->actingAs($user)->post('/billing/refunds', [
            'payment_id' => $payment->id,
            'amount' => 500,
            'reason' => 'Test refund',
        ])->assertRedirect('/billing/refunds');

        $this->assertDatabaseHas('refunds', ['payment_id' => $payment->id, 'status' => 'pending']);
    }

    public function test_refunds_page_renders_with_successful_payments(): void
    {
        $user = $this->admin();

        Payment::create([
            'subscriber_id' => null,
            'method_id' => null,
            'method_name' => 'Cash',
            'reference' => 'TXN-TEST-2',
            'amount' => 1500,
            'status' => Payment::STATUS_SUCCESS,
            'paid_at' => now(),
        ]);

        $this->actingAs($user)
            ->get('/billing/refunds')
            ->assertOk()
            ->assertSee('Refunds');
    }

    public function test_registration_creates_operator_and_logs_in(): void
    {
        \App\Models\Setting::set('auth.registration_enabled', '1', 'general');

        $this->post('/auth/register', [
            'name' => 'New Operator',
            'email' => 'operator@onlink.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/dashboard');

        $this->assertDatabaseHas('users', [
            'email' => 'operator@onlink.test',
            'role' => 'operator',
        ]);
    }

    public function test_registration_is_closed_by_default(): void
    {
        $this->get('/auth/register')->assertRedirect('/auth/login');

        $this->post('/auth/register', [
            'name' => 'Sneaky Operator',
            'email' => 'sneaky@onlink.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/auth/login');

        $this->assertDatabaseMissing('users', ['email' => 'sneaky@onlink.test']);
    }

    public function test_reset_password_accepts_query_token(): void
    {
        $user = User::factory()->create(['email' => 'reset@onlink.test']);
        $token = \Illuminate\Support\Facades\Password::createToken($user);

        $this->get('/auth/reset-password?token='.$token.'&email=reset@onlink.test')
            ->assertOk()
            ->assertSee('Reset Password');

        $this->post('/auth/reset-password', [
            'token' => $token,
            'email' => 'reset@onlink.test',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertRedirect('/auth/login');

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('newsecret123', $user->fresh()->password));
    }

    public function test_change_password_updates_current_password(): void
    {
        $user = User::factory()->create(['password' => \Illuminate\Support\Facades\Hash::make('oldsecret')]);

        $this->actingAs($user)->get('/settings/password')->assertOk();

        $this->actingAs($user)->post('/settings/password', [
            'current_password' => 'oldsecret',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertRedirect('/settings/general');

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('newsecret123', $user->fresh()->password));
    }

    public function test_change_password_rejects_wrong_current_password(): void
    {
        $user = User::factory()->create(['password' => \Illuminate\Support\Facades\Hash::make('oldsecret')]);

        $this->actingAs($user)->post('/settings/password', [
            'current_password' => 'wrongsecret',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('oldsecret', $user->fresh()->password));
    }

    public function test_operator_cannot_generate_vouchers(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)
            ->post('/billing/vouchers', [
                'name' => 'Blocked',
                'quantity' => 5,
                'package_id' => 1,
            ])
            ->assertForbidden();
    }

    public function test_hotspot_profiles_page_renders_gracefully_without_router(): void
    {
        $user = $this->admin();

        $this->actingAs($user)
            ->get('/network/hotspot-profiles')
            ->assertOk()
            ->assertSee('User Profiles')
            ->assertSee('No router configured yet.');
    }

    public function test_subscription_overview_renders_real_data(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $subscriber = Subscriber::create([
            'name' => 'Overview User',
            'phone' => '+255720000777',
            'status' => 'active',
            'created_by' => $user->id,
        ]);

        Subscription::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'starts_at' => now(),
            'expires_at' => now()->addDay(),
            'status' => 'active',
            'amount' => 2000,
        ]);

        $this->actingAs($user)
            ->get('/subscriptions')
            ->assertOk()
            ->assertSee('Subscription Overview')
            ->assertSee('Active Packages')
            ->assertSee('Daily');
    }

    public function test_active_subscription_can_be_extended(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $week = Package::create([
            'name' => 'Weekly',
            'price' => 8000,
            'duration_unit' => 'week',
            'duration_value' => 1,
            'speed_limit_mbps' => 5,
            'device_limit' => 2,
            'is_active' => true,
        ]);
        $subscriber = Subscriber::create([
            'name' => 'Extend User',
            'phone' => '+255721000888',
            'status' => 'active',
            'created_by' => $user->id,
        ]);

        $subscription = Subscription::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'status' => 'active',
            'amount' => 2000,
        ]);

        $this->actingAs($user)
            ->post("/subscriptions/{$subscription->id}/extend", ['package_id' => $week->id])
            ->assertRedirect('/subscriptions');

        $this->assertSame('active', $subscription->refresh()->status);
        $this->assertGreaterThanOrEqual(now()->addWeek()->addDay()->subMinute(), $subscription->expires_at);
        $this->assertLessThanOrEqual(now()->addWeek()->addDay()->addMinute(), $subscription->expires_at);
    }

    public function test_active_subscription_can_be_cancelled(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $subscriber = Subscriber::create([
            'name' => 'Cancel User',
            'phone' => '+255722000999',
            'status' => 'active',
            'created_by' => $user->id,
        ]);

        $subscription = Subscription::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'starts_at' => now(),
            'expires_at' => now()->addDay(),
            'status' => 'active',
            'amount' => 2000,
        ]);

        $this->actingAs($user)
            ->post("/subscriptions/{$subscription->id}/cancel")
            ->assertRedirect('/subscriptions');

        $this->assertSame('void', $subscription->refresh()->status);
    }

    public function test_expired_subscription_cannot_be_cancelled(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $subscriber = Subscriber::create([
            'name' => 'Late Cancel',
            'phone' => '+255723000000',
            'status' => 'active',
            'created_by' => $user->id,
        ]);

        $subscription = Subscription::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'starts_at' => now()->subDays(2),
            'expires_at' => now()->subDay(),
            'status' => 'expired',
            'amount' => 2000,
        ]);

        $this->actingAs($user)
            ->post("/subscriptions/{$subscription->id}/cancel")
            ->assertSessionHasErrors('subscription');

        $this->assertSame('expired', $subscription->refresh()->status);
    }

    public function test_subscription_can_be_deleted(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $subscriber = Subscriber::create([
            'name' => 'Delete User',
            'phone' => '+255724000111',
            'status' => 'active',
            'created_by' => $user->id,
        ]);

        $subscription = Subscription::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'starts_at' => now(),
            'expires_at' => now()->addDay(),
            'status' => 'active',
            'amount' => 2000,
        ]);

        $this->actingAs($user)
            ->delete("/subscriptions/{$subscription->id}")
            ->assertRedirect('/subscriptions');

        $this->assertDatabaseMissing('subscriptions', ['id' => $subscription->id]);
    }

    public function test_operator_cannot_manage_subscriptions(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $package = $this->package();
        $subscriber = Subscriber::create([
            'name' => 'Operator Guard',
            'phone' => '+255725000222',
            'status' => 'active',
            'created_by' => $operator->id,
        ]);

        $subscription = Subscription::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'starts_at' => now(),
            'expires_at' => now()->addDay(),
            'status' => 'active',
            'amount' => 2000,
        ]);

        $this->actingAs($operator)
            ->post("/subscriptions/{$subscription->id}/extend", ['package_id' => $package->id])
            ->assertForbidden();

        $this->actingAs($operator)
            ->post("/subscriptions/{$subscription->id}/cancel")
            ->assertForbidden();

        $this->actingAs($operator)
            ->delete("/subscriptions/{$subscription->id}")
            ->assertForbidden();

        $this->assertSame('active', $subscription->refresh()->status);
    }

    public function test_vouchers_page_renders_with_inventory(): void
    {
        $user = $this->admin();
        $package = $this->package();
        app(VoucherService::class)->generateBatch('Page Stock', 3, $package);
        app(VoucherService::class)->generateSingle($package, 'Counter sale');

        $this->actingAs($user)
            ->get('/billing/vouchers')
            ->assertOk()
            ->assertSee('Voucher Inventory')
            ->assertSee('Generate Single Voucher')
            ->assertSee('Generate Voucher Batch');
    }

    public function test_single_voucher_can_be_generated_standalone(): void
    {
        $package = $this->package();

        $service = app(VoucherService::class);
        $voucher = $service->generateSingle($package, 'Walk-in sale');

        $this->assertNull($voucher->batch_id);
        $this->assertSame('unused', $voucher->status);
        $this->assertSame($package->price, $voucher->amount);
        $this->assertSame('Walk-in sale', $voucher->notes);
        $this->assertDatabaseHas('vouchers', ['pin' => $voucher->pin, 'batch_id' => null]);
    }

    public function test_single_voucher_can_be_generated_via_route(): void
    {
        $user = $this->admin();
        $package = $this->package();

        $this->actingAs($user)
            ->post('/billing/vouchers/single', [
                'package_id' => $package->id,
                'notes' => 'Counter sale',
            ])
            ->assertRedirect('/billing/vouchers');

        $this->assertDatabaseHas('vouchers', [
            'package_id' => $package->id,
            'batch_id' => null,
            'status' => 'unused',
            'notes' => 'Counter sale',
        ]);
    }

    public function test_revoked_voucher_can_be_restored(): void
    {
        $user = $this->admin();
        $package = $this->package();

        $voucher = app(VoucherService::class)->generateSingle($package);

        $this->actingAs($user)->post("/billing/vouchers/{$voucher->id}/revoke")->assertRedirect('/billing/vouchers');
        $this->assertSame('revoked', $voucher->refresh()->status);

        $this->actingAs($user)->post("/billing/vouchers/{$voucher->id}/restore")->assertRedirect('/billing/vouchers');
        $this->assertSame('unused', $voucher->refresh()->status);
    }

    public function test_used_voucher_cannot_be_restored(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $subscriber = Subscriber::create([
            'name' => 'Restore Guard',
            'phone' => '+255719000666',
            'status' => 'active',
            'created_by' => $user->id,
        ]);

        $voucher = app(VoucherService::class)->generateSingle($package);
        app(VoucherService::class)->redeem($voucher->pin, $subscriber);

        $this->actingAs($user)
            ->post("/billing/vouchers/{$voucher->id}/restore")
            ->assertSessionHasErrors('voucher');

        $this->assertSame('used', $voucher->refresh()->status);
    }

    public function test_operator_cannot_generate_or_restore_single_vouchers(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $package = $this->package();
        $voucher = app(VoucherService::class)->generateSingle($package);

        $this->actingAs($operator)
            ->post('/billing/vouchers/single', ['package_id' => $package->id])
            ->assertForbidden();

        $this->actingAs($operator)
            ->post("/billing/vouchers/{$voucher->id}/restore")
            ->assertForbidden();
    }

    public function test_settings_save_via_route_defaults(): void
    {
        $user = $this->admin();

        $this->actingAs($user)->post('/settings/general', [
            'settings' => [
                'company.name' => 'OnLink Test',
                'company.city' => 'Mwanza',
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('settings', ['key' => 'company.name', 'value' => 'OnLink Test']);
    }

    public function test_fake_gateway_callback_completes_payment(): void
    {
        $user = $this->admin();
        $package = $this->package();
        $subscriber = Subscriber::create([
            'name' => 'Callback User',
            'phone' => '+255718000555',
            'status' => 'active',
            'created_by' => $user->id,
        ]);
        $method = PaymentMethod::create(['name' => 'Airtel', 'code' => 'airtel']);

        $paymentService = app(PaymentService::class);
        ['payment' => $payment] = $paymentService->initiate($subscriber, $package, $method);

        $this->post("/billing/payments/callback/{$payment->id}")
            ->assertOk()
            ->assertJson(['status' => 'success']);

        $this->assertSame(Payment::STATUS_SUCCESS, $payment->refresh()->status);
        $this->assertDatabaseHas('subscriptions', [
            'subscriber_id' => $subscriber->id,
            'status' => 'active',
            'package_id' => $package->id,
        ]);
    }

    public function test_portal_page_renders_packages_and_forms(): void
    {
        $package = $this->package();

        $this->get('/portal')
            ->assertOk()
            ->assertSee($package->name)
            ->assertSee('Pay &amp; Connect', false)
            ->assertSee('I Have a Voucher')
            ->assertSee('Voucher PIN');
    }

    public function test_portal_voucher_connect_creates_subscriber_and_subscription(): void
    {
        $package = $this->package();
        $voucher = app(VoucherService::class)->generateSingle($package, 'Front desk');

        $this->post('/portal/voucher', [
            'phone' => '0713 000 222',
            'pin' => $voucher->pin,
        ])
            ->assertRedirect(route('portal.success'));

        $subscriber = Subscriber::query()->where('phone', '255713000222')->first();

        $this->assertNotNull($subscriber);
        $this->assertSame('Client 255713000222', $subscriber->name);
        $this->assertSame('used', $voucher->refresh()->status);
        $this->assertDatabaseHas('subscriptions', [
            'subscriber_id' => $subscriber->id,
            'status' => 'active',
            'package_id' => $package->id,
        ]);

        $this->get(route('portal.success'))
            ->assertOk()
            ->assertSee("You're Connected!", false)
            ->assertSee('u'.$subscriber->id);
    }

    public function test_portal_voucher_rejects_invalid_pin(): void
    {
        $this->post('/portal/voucher', [
            'phone' => '0713000222',
            'pin' => 'NOT-A-VOUCHER',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('voucher');

        $this->assertDatabaseMissing('subscriptions', [
            'subscriber_id' => null,
        ]);
    }

    public function test_portal_mobile_pay_flow_completes_with_voucher_and_sms(): void
    {
        $package = $this->package();
        PaymentMethod::create(['name' => 'M-Pesa', 'code' => 'mpesa', 'is_active' => true]);

        $this->post('/portal/pay', [
            'phone' => '0714 555 666',
            'package_id' => $package->id,
        ])->assertRedirect();

        $payment = Payment::query()
            ->where('package_id', $package->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($payment);
        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
        $this->assertTrue($payment->payload['portal']);

        $this->get(route('portal.status', [
            'payment' => $payment->id,
            'token' => $payment->payload['access_token'],
        ]))
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'redirect' => route('portal.success'),
            ]);

        $this->assertSame(Payment::STATUS_SUCCESS, $payment->refresh()->status);

        $subscriber = Subscriber::query()->where('phone', '255714555666')->first();

        $this->assertNotNull($subscriber);
        $this->assertDatabaseHas('subscriptions', [
            'subscriber_id' => $subscriber->id,
            'status' => 'active',
            'package_id' => $package->id,
        ]);

        $voucher = app(\App\Services\Portal\PortalService::class)->voucherForPayment($payment);

        $this->assertNotNull($voucher);
        $this->assertSame('Mobile pay '.$payment->reference, $voucher->notes);
        $this->assertTrue($payment->payload['sms_queued']);

        $this->get(route('portal.success'))
            ->assertOk()
            ->assertSee("You're Connected!", false)
            ->assertSee($voucher->pin);
    }

    public function test_portal_mobile_pay_requires_valid_package(): void
    {
        PaymentMethod::create(['name' => 'M-Pesa', 'code' => 'mpesa', 'is_active' => true]);

        $this->post('/portal/pay', [
            'phone' => '0714000999',
            'package_id' => 9999,
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('package_id');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_portal_pending_page_renders(): void
    {
        $package = $this->package();
        $subscriber = Subscriber::create([
            'name' => 'Pending User',
            'phone' => '+255719000777',
            'status' => 'active',
        ]);
        $method = PaymentMethod::create(['name' => 'M-Pesa', 'code' => 'mpesa', 'is_active' => true]);

        $paymentService = app(PaymentService::class);
        ['payment' => $payment] = $paymentService->initiate($subscriber, $package, $method);

        $this->get(route('portal.pending', ['payment' => $payment->id]))
            ->assertOk()
            ->assertSee('Confirm the Payment Prompt')
            ->assertSee($payment->reference);
    }

    public function test_portal_index_renders_with_no_packages(): void
    {
        $this->get('/portal')
            ->assertOk()
            ->assertSee('No packages are available right now', false);
    }
}
