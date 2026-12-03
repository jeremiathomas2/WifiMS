<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentRequest;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments)
    {
    }

    public function index(Request $request): View
    {
        $payments = Payment::with(['subscriber', 'method'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('search'), fn ($q) => $q
                ->where('reference', 'like', "%{$request->string('search')}%")
                ->orWhereHas('subscriber', fn ($sq) => $sq->where('name', 'like', "%{$request->string('search')}%")))
            ->latest()
            ->paginate($this->perPage($request))
            ->withQueryString();

        $stats = [
            'revenue_today' => (float) Payment::where('status', Payment::STATUS_SUCCESS)
                ->where('paid_at', '>=', now()->startOfDay())
                ->sum('amount'),
            'transactions_today' => Payment::where('paid_at', '>=', now()->startOfDay())->count(),
            'pending' => Payment::where('status', Payment::STATUS_PENDING)->count(),
            'failed' => Payment::where('status', Payment::STATUS_FAILED)->count(),
        ];

        $methods = PaymentMethod::where('is_active', true)->get();

        return view('billing.payments', compact('payments', 'stats', 'methods'));
    }

    public function mobileMoney(): View
    {
        $methods = PaymentMethod::query()
            ->whereNotIn('code', ['cash', 'voucher'])
            ->orderBy('name')
            ->get();

        $methodIds = $methods->pluck('id');

        $aggregates = Payment::query()
            ->whereIn('method_id', $methodIds)
            ->selectRaw("method_id,
                COUNT(*) as total_transactions,
                COALESCE(SUM(CASE WHEN status = ? THEN amount ELSE 0 END), 0) as revenue,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as failed_count,
                MAX(paid_at) as last_paid_at", [
                Payment::STATUS_SUCCESS,
                Payment::STATUS_PENDING,
                Payment::STATUS_FAILED,
            ])
            ->groupBy('method_id')
            ->get()
            ->keyBy('method_id');

        $stats = [
            'channels' => $methods->where('is_active', true)->count(),
            'collected_today' => (float) Payment::query()
                ->whereIn('method_id', $methodIds)
                ->where('status', Payment::STATUS_SUCCESS)
                ->where('paid_at', '>=', now()->startOfDay())
                ->sum('amount'),
            'pending' => (int) $aggregates->sum(fn ($row) => (int) $row->pending_count),
            'failed' => (int) $aggregates->sum(fn ($row) => (int) $row->failed_count),
        ];

        $recentPayments = Payment::with(['subscriber', 'method'])
            ->whereIn('method_id', $methodIds)
            ->latest()
            ->limit(15)
            ->get();

        return view('billing.mobile-money', compact('methods', 'aggregates', 'stats', 'recentPayments'));
    }

    public function store(PaymentRequest $request): RedirectResponse
    {
        $method = PaymentMethod::findOrFail($request->integer('method_id'));
        $subscriber = \App\Models\Subscriber::findOrFail($request->integer('subscriber_id'));
        $package = \App\Models\Package::findOrFail($request->integer('package_id'));

        try {
            ['payment' => $payment, 'initiate' => $initiate] = $this->payments->initiate($subscriber, $package, $method);

            if ($payment->status === Payment::STATUS_PENDING && ($initiate['redirect'] ?? null)) {
                return redirect()->away($initiate['redirect']);
            }

            return redirect()
                ->route('billing.payments')
                ->with('status', "Payment {$payment->reference} initiated (".$initiate['message'].')');
        } catch (RuntimeException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }
    }
}
