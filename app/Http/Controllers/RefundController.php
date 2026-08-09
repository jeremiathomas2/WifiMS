<?php

namespace App\Http\Controllers;

use App\Http\Requests\RefundRequest;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RefundController extends Controller
{
    public function index(): View
    {
        $refunds = Refund::with(['payment.subscriber'])
            ->latest()
            ->paginate(20);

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

        Refund::create($request->validated());

        return redirect()
            ->route('billing.refunds')
            ->with('status', 'Refund request submitted.');
    }

    public function approve(Refund $refund): RedirectResponse
    {
        $refund->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        $refund->payment->markAs(Payment::STATUS_REFUNDED);

        return redirect()
            ->route('billing.refunds')
            ->with('status', 'Refund approved.');
    }

    public function reject(Refund $refund): RedirectResponse
    {
        $refund->update(['status' => 'rejected']);

        return redirect()
            ->route('billing.refunds')
            ->with('status', 'Refund rejected.');
    }
}
