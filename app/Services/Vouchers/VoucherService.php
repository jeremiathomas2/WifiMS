<?php

namespace App\Services\Vouchers;

use App\Models\Package;
use App\Models\Subscriber;
use App\Models\Subscription;
use App\Models\Voucher;
use App\Models\VoucherBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VoucherService
{
    /**
     * @param  int  $quantity  Number of vouchers to generate.
     */
    public function generateBatch(string $name, int $quantity, Package $package, ?string $notes = null): VoucherBatch
    {
        return DB::transaction(function () use ($name, $quantity, $package, $notes) {
            $batch = VoucherBatch::create([
                'package_id' => $package->id,
                'name' => $name,
                'quantity' => $quantity,
                'status' => 'active',
                'generated_by' => auth()->id(),
                'notes' => $notes,
            ]);

            $pins = [];
            for ($i = 0; $i < $quantity; $i++) {
                $pins[] = $this->generatePin();
            }

            foreach (array_unique($pins) as $pin) {
                Voucher::create([
                    'batch_id' => $batch->id,
                    'package_id' => $package->id,
                    'amount' => $package->price,
                    'pin' => $pin,
                    'status' => 'unused',
                ]);
            }

            return $batch->refresh();
        });
    }

    /**
     * Generate a single standalone voucher outside of any batch.
     *
     * @throws \RuntimeException When generation runs out of unique pins.
     */
    public function generateSingle(Package $package, ?string $notes = null, ?int $paymentId = null): Voucher
    {
        $pin = $this->generatePin();

        return Voucher::create([
            'batch_id' => null,
            'package_id' => $package->id,
            'amount' => $package->price,
            'pin' => $pin,
            'status' => 'unused',
            'notes' => $notes,
            'payment_id' => $paymentId,
        ]);
    }

    /**
     * Redeem an unused voucher and provision the subscription.
     *
     * @throws \RuntimeException When the pin is invalid or already used.
     */
    public function redeem(string $pin, Subscriber $subscriber): Subscription
    {
        $voucher = Voucher::query()->where('pin', strtoupper($pin))->first();

        if ($voucher === null) {
            throw new \RuntimeException('Voucher not found.');
        }

        if ($voucher->status !== 'unused') {
            throw new \RuntimeException('Voucher already used or revoked.');
        }

        $package = $voucher->package;

        if ($package === null) {
            throw new \RuntimeException('Voucher has no linked package.');
        }

        return DB::transaction(function () use ($voucher, $subscriber, $package) {
            $start = $subscriber->activeSubscription()?->expires_at?->isFuture() === true
                ? $subscriber->activeSubscription()->expires_at
                : now();

            $subscription = Subscription::create([
                'subscriber_id' => $subscriber->id,
                'package_id' => $package->id,
                'starts_at' => $start,
                'expires_at' => $start->copy()->add($package->duration_unit, $package->duration_value),
                'status' => 'active',
                'amount' => $voucher->amount,
            ]);

            $voucher->update([
                'status' => 'used',
                'used_by_subscriber_id' => $subscriber->id,
                'redeemed_subscription_id' => $subscription->id,
                'used_at' => now(),
            ]);

            $subscriber->update(['status' => 'active']);

            return $subscription;
        });
    }

    public function generatePin(int $length = 12): string
    {
        do {
            $pin = strtoupper(Str::random($length));
        } while (Voucher::query()->where('pin', $pin)->exists());

        return $pin;
    }
}
