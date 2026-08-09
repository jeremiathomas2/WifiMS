<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class PaymentCallbackController extends Controller
{
    public function __construct(private readonly PaymentService $payments)
    {
    }

    public function __invoke(Request $request, Payment $payment): JsonResponse
    {
        if ($payment->status === Payment::STATUS_SUCCESS) {
            return response()->json(['status' => 'ok']);
        }

        try {
            $status = app(\App\Services\Payments\PaymentGateway::class)->verify($payment);
        } catch (RuntimeException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        if ($status === Payment::STATUS_SUCCESS) {
            $subscription = $this->payments->complete($payment);
            app(\App\Services\Portal\PortalService::class)->handlePaymentSuccess($payment, $subscription);
        } elseif ($status === Payment::STATUS_FAILED) {
            $this->payments->fail($payment);
        }

        return response()->json(['status' => $status]);
    }
}
