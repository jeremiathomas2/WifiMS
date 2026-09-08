<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PaymentService;
use App\Services\Portal\PortalService;
use Illuminate\Console\Command;

class ReconcilePayments extends Command
{
    protected $signature = 'payments:reconcile';

    protected $description = 'Recover pending payments missed by the webhook by querying the gateway';

    public function handle(PaymentService $service, PaymentGateway $gateway): int
    {
        $stale = Payment::query()
            ->where('status', Payment::STATUS_PENDING)
            ->where('updated_at', '<', now()->subMinutes((int) config('payment.reconcile_after_minutes', 5)))
            ->orderBy('id')
            ->with('subscriber')
            ->get();

        $completed = 0;
        $failed = 0;

        foreach ($stale as $payment) {
            try {
                $status = $gateway->verify($payment);

                if ($status === Payment::STATUS_SUCCESS) {
                    $subscription = $service->complete($payment);

                    // Portal payments have extra side-effects (voucher, SMS,
                    // provisioning) that are only run when the customer's
                    // browser polls the status endpoint. Re-run them here so a
                    // missed webhook + abandoned poll still delivers service.
                    if (($payment->payload['portal'] ?? false) === true) {
                        app(PortalService::class)->handlePaymentSuccess($payment, $subscription);
                    }

                    $completed++;
                } elseif ($status === Payment::STATUS_FAILED) {
                    $service->fail($payment);
                    $failed++;
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $this->info("Reconciled payments: {$completed} completed, {$failed} failed.");

        return self::SUCCESS;
    }
}