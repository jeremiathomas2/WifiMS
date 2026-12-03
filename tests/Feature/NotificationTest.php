<?php

namespace Tests\Feature;

use App\Mail\ExpiryReminder;
use App\Mail\SubscriptionReceipt;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\OperationalNotification;
use App\Services\Payments\FakePaymentGateway;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_sms_log_driver_writes_to_log(): void
    {
        Setting::set('sms.provider', 'log');

        $messages = [];
        Log::listen(function ($event) use (&$messages): void {
            $messages[] = $event->message;
        });

        app(\App\Services\Notifications\SmsService::class)->send('+255712345678', 'Hello');

        $this->assertNotEmpty($messages);
        $this->assertStringContainsString('SMS dispatch', $messages[0]);
    }

    public function test_sms_africastalking_driver_posts_message(): void
    {
        Setting::set('sms.provider', 'africastalking');
        Setting::set('sms.username', 'onlink');
        Setting::set('sms.api_key', 'test-key');
        Setting::set('sms.sender_id', 'ONLINK');

        Http::fake([
            'api.africastalking.com/*' => Http::response(['SMSMessageData' => ['Recipients' => []]], 200),
        ]);

        $ok = app(\App\Services\Notifications\SmsService::class)->send('+255712345678', 'Hello AT');

        $this->assertTrue($ok);
        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'africastalking.com/version1/messaging')
                && $request['to'] === '255712345678'
                && $request['message'] === 'Hello AT';
        });
    }

    public function test_sms_beem_driver_posts_message(): void
    {
        Setting::set('sms.provider', 'beem');
        Setting::set('sms.api_key', 'beem-key');
        Setting::set('sms.api_secret', 'beem-secret');
        Setting::set('sms.sender_id', 'ONLINK');

        Http::fake([
            'apisms.beem.africa/*' => Http::response(['code' => 100], 200),
        ]);

        $ok = app(\App\Services\Notifications\SmsService::class)->send('+255712345678', 'Hello Beem');

        $this->assertTrue($ok);
        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'beem.africa/public/v1/send')
                && $request['message'] === 'Hello Beem'
                && $request['recipients'][0]['dest_addr'] === '255712345678';
        });
    }

    public function test_expiry_reminder_command_sends_sms_and_email(): void
    {
        Setting::set('sms.provider', 'log');
        Setting::set('sms.remind_hours_before', 24);
        Setting::set('email.expiry_reminders_enabled', 1);

        $user = User::factory()->create(['role' => 'admin']);
        $package = $this->package();
        $subscriber = Subscriber::create([
            'name' => 'Reminder User',
            'phone' => '+255712345678',
            'email' => 'reminder@example.com',
            'status' => 'active',
            'created_by' => $user->id,
        ]);

        Subscription::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'starts_at' => now(),
            'expires_at' => now()->addHours(12),
            'status' => 'active',
            'amount' => 2000,
        ]);

        $messages = [];
        Log::listen(function ($event) use (&$messages): void {
            $messages[] = $event->message;
        });
        Mail::fake();

        $this->artisan('subscriber:remind')->assertSuccessful();

        $this->assertNotEmpty($messages);
        $this->assertStringContainsString('SMS dispatch', $messages[0]);
        Mail::assertSent(ExpiryReminder::class, fn ($mail) => $mail->hasTo('reminder@example.com'));
    }

    public function test_expiry_summary_is_sent_in_app_when_sms_and_email_are_disabled(): void
    {
        Setting::set('sms.provider', 'none');
        Setting::set('email.expiry_reminders_enabled', 0);

        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $package = $this->package();
        $subscriber = Subscriber::create([
            'name' => 'Expiring User',
            'phone' => '+255715678901',
            'email' => 'expiring@example.com',
            'status' => 'active',
            'created_by' => $user->id,
        ]);

        Subscription::create([
            'subscriber_id' => $subscriber->id,
            'package_id' => $package->id,
            'starts_at' => now(),
            'expires_at' => now()->addHours(12),
            'status' => 'active',
            'amount' => 2000,
        ]);

        Mail::fake();

        $this->artisan('subscriber:remind')->assertSuccessful();

        Mail::assertNothingSent();
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'notifiable_type' => User::class,
            'type' => OperationalNotification::class,
        ]);

        $notification = $user->notifications()->first();
        $this->assertSame('expiry_alert', $notification->data['event']);
        $this->assertStringContainsString('1 subscriber(s)', $notification->data['message']);
    }

    public function test_payment_completion_sends_receipt_when_enabled(): void
    {
        Setting::set('email.receipts_enabled', 1);
        Setting::set('email.from_address', 'no-reply@onlink.test');
        Setting::set('email.from_name', 'OnLink Net');

        $user = User::factory()->create(['role' => 'admin']);
        $package = $this->package();
        $subscriber = Subscriber::create([
            'name' => 'Receipt User',
            'phone' => '+255713456789',
            'email' => 'receipt@example.com',
            'status' => 'active',
            'created_by' => $user->id,
        ]);
        $method = PaymentMethod::create(['name' => 'M-Pesa', 'code' => 'mpesa']);

        $this->app->instance(PaymentGateway::class, new FakePaymentGateway);
        $service = app(PaymentService::class);
        ['payment' => $payment] = $service->initiate($subscriber, $package, $method);

        Mail::fake();

        $service->complete($payment);

        Mail::assertSent(SubscriptionReceipt::class, fn ($mail) => $mail->hasTo('receipt@example.com'));
    }

    public function test_payment_completion_skips_receipt_when_disabled(): void
    {
        Setting::set('email.receipts_enabled', 0);

        $user = User::factory()->create(['role' => 'admin']);
        $package = $this->package();
        $subscriber = Subscriber::create([
            'name' => 'No Receipt User',
            'phone' => '+255714567890',
            'email' => 'noreceipt@example.com',
            'status' => 'active',
            'created_by' => $user->id,
        ]);
        $method = PaymentMethod::create(['name' => 'Airtel', 'code' => 'airtel']);

        $this->app->instance(PaymentGateway::class, new FakePaymentGateway);
        $service = app(PaymentService::class);
        ['payment' => $payment] = $service->initiate($subscriber, $package, $method);

        Mail::fake();

        $service->complete($payment);

        Mail::assertNothingSent();
    }
}
