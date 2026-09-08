<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PaymentService;
use App\Services\Portal\PortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class PaymentCallbackController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly PaymentGateway $gateway,
    ) {
    }

    public function __invoke(Request $request, Payment $payment): JsonResponse
    {
        if (! $this->gateway->verifyWebhook($request)) {
            return response()->json(['status' => 'error', 'message' => 'Invalid webhook signature.'], 401);
        }

        if ($payment->status === Payment::STATUS_SUCCESS) {
            return response()->json(['status' => 'ok']);
        }

        try {
            $status = $this->gateway->verify($payment);
        } catch (RuntimeException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        if ($status === Payment::STATUS_SUCCESS) {
            $subscription = $this->payments->complete($payment);
            app(PortalService::class)->handlePaymentSuccess($payment, $subscription);
        } elseif ($status === Payment::STATUS_FAILED) {
            $this->payments->fail($payment);
        }

        return response()->json(['status' => $status]);
    }
}
