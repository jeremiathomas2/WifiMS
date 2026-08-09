<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherBatch;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::updateOrCreate(['email' => 'test@example.com'], [
            'name' => 'Test User',
            'password' => 'password',
            'role' => 'operator',
        ]);

        User::updateOrCreate(['email' => 'admin@onlink.test'], [
            'name' => 'Administrator',
            'password' => 'admin123',
            'role' => 'admin',
        ]);

        $admin = User::where('email', 'admin@onlink.test')->first();

        Setting::set('company.name', 'OnLink Net', 'general');
        Setting::set('company.city', 'Mwanza, Tanzania', 'general');
        Setting::set('payment.currency', 'TZS', 'general');
        Setting::set('sms.provider', 'log', 'sms');
        Setting::set('email.from_address', 'no-reply@onlink.test', 'email');

        foreach (['M-Pesa' => 'mpesa', 'Airtel' => 'airtel', 'Tigo Pesa' => 'tigo', 'Cash' => 'cash', 'Voucher' => 'voucher'] as $name => $code) {
            PaymentMethod::updateOrCreate(['code' => $code], ['name' => $name]);
        }

        $branches = collect([
            ['name' => 'Main Campus', 'city' => 'Mwanza', 'manager_name' => 'Joseph Maganga'],
            ['name' => 'Hostel A', 'city' => 'Mwanza', 'manager_name' => 'Grace Nkosi'],
            ['name' => 'Hostel B', 'city' => 'Mwanza', 'manager_name' => 'Peter Baraka'],
        ])->map(fn (array $data) => Branch::create($data));

        $packages = collect([
            ['name' => 'Hourly', 'price' => 500, 'duration_unit' => 'hour', 'duration_value' => 1, 'speed_limit_mbps' => 2, 'device_limit' => 1, 'hotspot_profile' => 'hourly', 'description' => '2 Mbps speed'],
            ['name' => 'Daily', 'price' => 2000, 'duration_unit' => 'day', 'duration_value' => 1, 'speed_limit_mbps' => 5, 'device_limit' => 2, 'hotspot_profile' => 'daily', 'is_featured' => true, 'description' => '5 Mbps speed'],
            ['name' => 'Weekly', 'price' => 8000, 'duration_unit' => 'week', 'duration_value' => 1, 'speed_limit_mbps' => 10, 'device_limit' => 3, 'hotspot_profile' => 'weekly', 'description' => '10 Mbps speed'],
            ['name' => 'Monthly', 'price' => 20000, 'duration_unit' => 'month', 'duration_value' => 1, 'speed_limit_mbps' => 20, 'device_limit' => 5, 'hotspot_profile' => 'monthly', 'description' => '20 Mbps speed'],
        ])->map(fn (array $data) => Package::create($data));

        $methods = PaymentMethod::pluck('id', 'code');

        $subscriberData = [
            ['name' => 'John Mwenda', 'phone' => '+255712345001', 'email' => 'john@example.com', 'branch_id' => $branches[0]->id],
            ['name' => 'Amina Khalid', 'phone' => '+255713345002', 'email' => 'amina@example.com', 'branch_id' => $branches[1]->id],
            ['name' => 'Rehema Hassan', 'phone' => '+255714345003', 'email' => 'rehema@example.com', 'branch_id' => $branches[2]->id],
            ['name' => 'Peter Baraka', 'phone' => '+255715345004', 'email' => 'peter@example.com', 'branch_id' => $branches[0]->id],
            ['name' => 'Grace Nkosi', 'phone' => '+255716345005', 'email' => 'grace@example.com', 'branch_id' => $branches[1]->id],
            ['name' => 'Issa Malima', 'phone' => '+255717345006', 'email' => 'issa@example.com', 'branch_id' => $branches[2]->id],
        ];

        $subscribers = collect($subscriberData)
            ->map(fn (array $data) => Subscriber::create($data + ['created_by' => $admin->id]));

        $daily = $packages->firstWhere('name', 'Daily');
        $weekly = $packages->firstWhere('name', 'Weekly');
        $monthly = $packages->firstWhere('name', 'Monthly');
        $hourly = $packages->firstWhere('name', 'Hourly');

        // Active subscriptions (daily/weekly/monthly)
        foreach ([0 => $daily, 1 => $weekly, 2 => $monthly, 3 => $hourly, 4 => $daily, 5 => $weekly] as $index => $package) {
            $subscriber = $subscribers[$index];
            $now = now();
            $starts = $now->subHours(rand(1, 12));

            $subscription = Subscription::create([
                'subscriber_id' => $subscriber->id,
                'package_id' => $package->id,
                'starts_at' => $starts,
                'expires_at' => $starts->copy()->add($package->duration_unit, $package->duration_value),
                'status' => 'active',
                'amount' => $package->price,
            ]);

            Payment::create([
                'subscriber_id' => $subscriber->id,
                'subscription_id' => $subscription->id,
                'method_id' => $methods[['mpesa', 'airtel', 'tigo'][$index % 3]],
                'method_name' => PaymentMethod::find($methods[['mpesa', 'airtel', 'tigo'][$index % 3]])->name,
                'reference' => 'TXN-'.now()->format('Y').'-'.str_pad((string) ($index + 1), 5, '0', STR_PAD_LEFT),
                'amount' => $package->price,
                'status' => 'success',
                'provider' => 'fake',
                'paid_at' => $starts,
            ]);
        }

        // One expired subscription
        $expiredSubscriber = $subscribers[2];
        Subscription::create([
            'subscriber_id' => $expiredSubscriber->id,
            'package_id' => $monthly->id,
            'starts_at' => now()->subMonths(1)->subDays(2),
            'expires_at' => now()->subDays(2),
            'status' => 'expired',
            'amount' => $monthly->price,
        ]);
        $expiredSubscriber->update(['status' => 'expired']);

        // One pending payment
        Payment::create([
            'subscriber_id' => $subscribers[5]->id,
            'method_id' => $methods['tigo'],
            'method_name' => 'Tigo Pesa',
            'reference' => 'TXN-'.now()->format('Y').'-00007',
            'amount' => $hourly->price,
            'status' => 'pending',
            'provider' => 'fake',
        ]);

        // A voucher batch + vouchers
        $batch = VoucherBatch::create([
            'package_id' => $daily->id,
            'name' => 'Daily Test Batch',
            'quantity' => 10,
            'status' => 'active',
            'generated_by' => $admin->id,
            'notes' => 'Seed batch',
        ]);

        for ($i = 0; $i < 10; $i++) {
            Voucher::create([
                'batch_id' => $batch->id,
                'package_id' => $daily->id,
                'amount' => $daily->price,
                'pin' => strtoupper(substr(md5(uniqid((string) $i, true)), 0, 12)),
                'status' => 'unused',
            ]);
        }
    }
}
