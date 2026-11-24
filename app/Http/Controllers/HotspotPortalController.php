<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Services\Portal\HotspotHandoff;
use App\Services\Portal\PortalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Public endpoints called by the standalone RouterOS-hosted login.html.
 * They are CSRF-exempt (the captive page has no Laravel session) and
 * rate-limited in the route definition.
 */
class HotspotPortalController extends Controller
{
    public function __construct(
        private readonly PortalService $portal,
        private readonly HotspotHandoff $handoff,
    ) {
    }

    public function voucher(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pin' => ['required', 'string', 'max:20'],
            'phone' => ['nullable', 'string', 'max:50'],
            'login_url' => ['nullable', 'string', 'max:2048'],
            'dst' => ['nullable', 'string', 'max:2048'],
            'popup' => ['nullable', 'string', 'max:20'],
            'mac' => ['nullable', 'string', 'max:50'],
            'ip' => ['nullable', 'string', 'max:50'],
            'ssid' => ['nullable', 'string', 'max:100'],
        ]);

        $context = $this->handoff->contextFrom($validated);

        try {
            $subscription = $this->portal->connectWithVoucher(
                (string) ($validated['phone'] ?? ''),
                $validated['pin'],
            );
        } catch (RuntimeException $e) {
            return $this->handoff->errorRedirect($context, $e->getMessage());
        }

        return $this->handoff->connectRedirect($context, $subscription->subscriber);
    }

    public function subscribe(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:50'],
            'package_id' => ['required', 'exists:packages,id'],
            'auto_renew' => ['sometimes', 'boolean'],
            'login_url' => ['nullable', 'string', 'max:2048'],
            'dst' => ['nullable', 'string', 'max:2048'],
            'popup' => ['nullable', 'string', 'max:20'],
            'mac' => ['nullable', 'string', 'max:50'],
            'ip' => ['nullable', 'string', 'max:50'],
            'ssid' => ['nullable', 'string', 'max:100'],
        ]);

        $context = $this->handoff->contextFrom($validated);
        $package = Package::findOrFail($validated['package_id']);

        if (! $package->is_active) {
            return $this->handoff->errorRedirect($context, 'This package is not available right now.');
        }

        try {
            $subscriber = $this->portal->findOrCreateSubscriber($validated['phone']);

            ['payment' => $payment] = $this->portal->initiatePayment(
                $subscriber,
                $package,
                $request->boolean('auto_renew'),
                $context,
            );
        } catch (RuntimeException $e) {
            return $this->handoff->errorRedirect($context, $e->getMessage());
        }

        return redirect()->route('portal.pending', ['payment' => $payment->id]);
    }
}
