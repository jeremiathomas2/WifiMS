<?php

namespace App\Http\Controllers;

use App\Http\Requests\RefundRequest;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Voucher;
use App\Services\Mikrotik\HotspotService;
use App\Services\Notifications\InAppNotificationService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class RefundController extends Controller
{
    public function index(Request $request): View
    {
        $refunds = Refund::with(['payment.subscriber'])
            ->latest()
            ->paginate($this->perPage($request))
            ->withQueryString();

        $stats = [
            'pending' => Refund::where('status', 'pending')->count(),
            'approved' => Refund::where('status', 'approved')->count(),
            'rejected' => Refund::where('status', 'rejected')->count(),
            'total_amount' => (float) Refund::where('status', 'approved')->sum('amount'),
        ];

        $successfulPayments = Payment::with(['subscriber'])
            ->where('status', Payment::STATUS_SUCCESS)
            ->whereDoesntHave('refund')
            ->latest()
            ->limit(50)
            ->get();

        return view('billing.refunds', compact('refunds', 'stats', 'successfulPayments'));
    }

    public function store(RefundRequest $request): RedirectResponse
    {
        $payment = Payment::findOrFail($request->integer('payment_id'));

        if ($payment->status !== Payment::STATUS_SUCCESS) {
            return back()->withErrors(['refund' => 'Only successful payments can be refunded.']);
        }

        $amount = (float) $request->input('amount');

        if ($amount > (float) $payment->amount) {
            return back()->withErrors(['refund' => "Refund amount cannot exceed the paid amount (".number_format((float) $payment->amount, 0).').']);
        }

        $alreadyRequested = Refund::query()
            ->where('payment_id', $payment->id)
            ->whereIn('status', ['pending', 'approved'])
            ->exists();

        if ($alreadyRequested) {
            return back()->withErrors(['refund' => 'A refund for this payment is already pending or approved.']);
        }

        Refund::create($request->validated());

        app(InAppNotificationService::class)->notifyRoles(
            'refund_requested',
            'Refund request received',
            Money::format($amount).' refund requested for '.($payment->subscriber?->name ?? 'a subscriber').'.',
            route('billing.refunds'),
            'warning',
            auth()->id(),
        );

        return redirect()
            ->route('billing.refunds')
            ->with('status', 'Refund request submitted.');
    }

    public function approve(Refund $refund): RedirectResponse
    {
        $claimed = DB::transaction(function () use ($refund): bool {
            // Claim the refund atomically (pending -> approved) so two
            // concurrent approvals can never both succeed. The DB also has a
            // unique (payment_id, status) constraint as a backstop.
            $claimed = Refund::query()
                ->whereKey($refund->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'approved',
                    'approved_by' => auth()->id(),
                    'approved_at' => now(),
                ]);

            if (! $claimed) {
                return false;
            }

            $payment = $refund->payment;

            if ($payment === null) {
                throw new RuntimeException('Refund has no linked payment.');
            }

            $payment->markAs(Payment::STATUS_REFUNDED);

            // Close the revenue leak: revoke any voucher issued for this
            // payment and void the linked subscription so the refunded
            // customer cannot keep using the service.
            $voucher = Voucher::query()->where('payment_id', $payment->id)->first();

            if ($voucher !== null && $voucher->status === 'unused') {
                $voucher->update(['status' => 'revoked']);
            }

            $subscription = $payment->subscription;

            if ($subscription !== null && $subscription->isActive()) {
                $subscription->update(['status' => 'void']);
            }

            return true;
        });

        if (! $claimed) {
            return back()->withErrors(['refund' => 'This refund is no longer pending.']);
        }

        // Network side-effect runs after the DB transaction commits; failures
        // are logged and non-fatal (reconciled by subscriber:expire).
        $subscriber = $refund->payment?->subscriber;

        if ($subscriber !== null) {
            app(HotspotService::class)->disable($subscriber);
        }

        app(InAppNotificationService::class)->notifyRoles(
            'refund_updated',
            'Refund approved',
            Money::format($refund->amount).' refund for '.($subscriber?->name ?? 'a subscriber').' was approved.',
            route('billing.refunds'),
            'success',
            auth()->id(),
        );

        return redirect()
            ->route('billing.refunds')
            ->with('status', 'Refund approved.');
    }

    public function reject(Refund $refund): RedirectResponse
    {
        $refund->update(['status' => 'rejected']);

        app(InAppNotificationService::class)->notifyRoles(
            'refund_updated',
            'Refund rejected',
            Money::format($refund->amount).' refund request was rejected.',
            route('billing.refunds'),
            'info',
            auth()->id(),
        );

        return redirect()
            ->route('billing.refunds')
            ->with('status', 'Refund rejected.');
    }
}