<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PaymentService;
use App\Services\Portal\HotspotHandoff;
use App\Services\Portal\PortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class PortalController extends Controller
{
    public function __construct(
        private readonly PortalService $portal,
        private readonly PaymentGateway $gateway,
        private readonly PaymentService $payments,
        private readonly HotspotHandoff $hotspotHandoff,
    ) {
    }

    public function index(): View
    {
        $packages = Package::query()
            ->where('is_active', true)
            ->orderBy('price')
            ->get();

        return view('portal.index', [
            'packages' => $packages,
            'company' => Setting::get('company.name', 'OnLink Net'),
            'city' => (string) Setting::get('company.city', ''),
            'currency' => (string) config('payment.currency', 'TZS'),
        ]);
    }

    public function voucher(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['nullable', 'string'],
            'pin' => ['required', 'string', 'max:20'],
        ]);

        try {
            $subscription = $this->portal->connectWithVoucher((string) ($validated['phone'] ?? ''), $validated['pin']);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['voucher' => $e->getMessage()]);
        }

        $subscriber = $subscription->subscriber;

        session()->flash('portal_connected', [
            'via' => 'voucher',
            'phone' => $subscriber->phone,
            'package' => $subscription->package?->name,
            'expires_at' => $subscription->expires_at->format('M d, H:i'),
            'pin' => strtoupper($validated['pin']),
        ] + $this->portal->connectionDetails($subscriber));

        return redirect()->route('portal.success');
    }

    public function pay(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string'],
            'package_id' => ['required', 'exists:packages,id'],
            'auto_renew' => ['sometimes', 'boolean'],
        ]);

        $package = Package::findOrFail($validated['package_id']);

        if (! $package->is_active) {
            return back()->withInput()->withErrors(['package_id' => 'This package is not available right now.']);
        }

        try {
            $subscriber = $this->portal->findOrCreateSubscriber($validated['phone']);
            ['payment' => $payment] = $this->portal->initiatePayment(
                $subscriber,
                $package,
                $request->boolean('auto_renew'),
            );
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['pay' => $e->getMessage()]);
        }

        return redirect()->route('portal.pending', ['payment' => $payment->id]);
    }

    public function pending(Payment $payment): View
    {
        return view('portal.pending', [
            'payment' => $payment,
            'token' => $this->portal->accessTokenFor($payment),
            'company' => Setting::get('company.name', 'OnLink Net'),
            'currency' => (string) config('payment.currency', 'TZS'),
        ]);
    }

    public function status(Request $request, Payment $payment): JsonResponse
    {
        $expected = $this->portal->accessTokenFor($payment);
        $provided = (string) $request->string('token');

        if (! hash_equals($expected, $provided)) {
            abort(403, 'Invalid access token.');
        }

        if ($payment->status !== Payment::STATUS_SUCCESS) {
            try {
                $status = $this->gateway->verify($payment);
            } catch (RuntimeException $e) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
            }

            if ($status === Payment::STATUS_SUCCESS) {
                $subscription = $this->payments->complete($payment);
                $payment->refresh();

                // Captive-portal payments carry the router context: provision
                // synchronously so credentials work by the time we redirect.
                $hotspotContext = $payment->payload['hotspot'] ?? null;
                $this->portal->handlePaymentSuccess(
                    $payment,
                    $subscription,
                    is_array($hotspotContext) && $hotspotContext !== [],
                );
            } elseif ($status === Payment::STATUS_FAILED) {
                $this->payments->fail($payment);

                return response()->json(['status' => 'failed']);
            } else {
                return response()->json(['status' => 'pending']);
            }
        }

        $voucher = $this->portal->voucherForPayment($payment);
        $subscriber = $payment->subscriber;
        $hotspotContext = $payment->payload['hotspot'] ?? null;

        $data = [
            'status' => 'success',
            'pin' => $voucher?->pin,
            'redirect' => route('portal.success'),
        ];

        if ($subscriber !== null) {
            $connected = [
                'via' => 'mobile',
                'phone' => $subscriber->phone,
                'package' => $payment->package?->name,
                'expires_at' => $payment->subscription?->expires_at?->format('M d, H:i'),
                'pin' => $voucher?->pin,
            ] + $this->portal->connectionDetails($subscriber);

            session()->flash('portal_connected', $connected);

            $data['connected'] = $connected;

            if (is_array($hotspotContext) && $hotspotContext !== []) {
                $hotspotUrl = $this->hotspotHandoff->connectUrl($hotspotContext, $subscriber);

                if ($hotspotUrl !== null) {
                    $data['redirect'] = $hotspotUrl;
                }
            }
        }

        return response()->json($data);
    }

    public function success(): View
    {
        return view('portal.success', [
            'connected' => session('portal_connected'),
            'company' => Setting::get('company.name', 'OnLink Net'),
        ]);
    }
}
