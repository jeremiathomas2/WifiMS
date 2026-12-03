<?php

namespace App\Console\Commands;

use App\Mail\ExpiryReminder;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Services\Notifications\InAppNotificationService;
use App\Services\Notifications\SmsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendExpiryReminders extends Command
{
    protected $signature = 'subscriber:remind';

    protected $description = 'Send SMS and email reminders for subscriptions expiring soon';

    public function handle(SmsService $sms): int
    {
        $hours = (int) Setting::get('sms.remind_hours_before', 24);
        $smsEnabled = Setting::get('sms.provider', 'log') !== 'none';
        $emailEnabled = (int) Setting::get('email.expiry_reminders_enabled', 0) === 1;

        if (! $smsEnabled && ! $emailEnabled) {
            $this->line('SMS and email reminders are disabled; checking in-app expiry alerts only.');
        }

        $reminders = Subscriber::query()
            ->where('status', 'active')
            ->whereHas('subscriptions', function ($q) use ($hours): void {
                $q->where('status', 'active')
                    ->whereBetween('expires_at', [now(), now()->addHours($hours)]);
            })
            ->with(['subscriptions' => function ($q) use ($hours): void {
                $q->where('status', 'active')
                    ->whereBetween('expires_at', [now(), now()->addHours($hours)]);
            }])
            ->get();

        $count = 0;

        foreach ($reminders as $subscriber) {
            $subscription = $subscriber->subscriptions->sortBy('expires_at')->first();

            if ($subscription === null) {
                continue;
            }

            if ($smsEnabled && $subscriber->phone !== null && $subscriber->phone !== '') {
                $sms->send($subscriber->phone, 'Your OnLink Net subscription expires '.$subscription->expires_at->format('M d, H:i').'. Please renew to stay connected.');
            }

            if ($emailEnabled && $subscriber->email !== null && $subscriber->email !== '') {
                Mail::to($subscriber->email)->send(new ExpiryReminder($subscription));
            }

            $count++;
        }

        if ($count > 0) {
            app(InAppNotificationService::class)->notifyRoles(
                'expiry_alert',
                'Subscriptions expiring soon',
                "{$count} subscriber(s) have a subscription expiring within {$hours} hour(s).",
                route('subscribers.active'),
                'warning',
            );
        }

        $this->info("Sent reminders to {$count} subscriber(s).");

        return self::SUCCESS;
    }
}
