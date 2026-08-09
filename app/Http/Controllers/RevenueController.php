<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use Illuminate\View\View;

class RevenueController extends Controller
{
    public function index(): View
    {
        $from = now()->subMonths(6)->startOfMonth();
        $to = now()->endOfDay();

        $byBranch = Branch::query()
            ->withCount(['subscribers'])
            ->get()
            ->map(fn (Branch $branch) => [
                'name' => $branch->name,
                'revenue' => (float) Payment::where('status', Payment::STATUS_SUCCESS)
                    ->where('paid_at', '>=', $from)
                    ->where('paid_at', '<=', $to)
                    ->whereHas('subscriber', fn ($q) => $q->where('branch_id', $branch->id))
                    ->sum('amount'),
                'subscribers' => $branch->subscribers_count,
            ]);

        $byPackage = Package::query()
            ->withCount('subscriptions')
            ->get()
            ->map(fn (Package $package) => [
                'name' => $package->name,
                'revenue' => (float) Payment::where('status', Payment::STATUS_SUCCESS)
                    ->where('paid_at', '>=', $from)
                    ->where('paid_at', '<=', $to)
                    ->whereHas('subscription', fn ($q) => $q->where('package_id', $package->id))
                    ->sum('amount'),
                'subscriptions' => $package->subscriptions_count,
            ]);

        $byChannel = PaymentMethod::query()
            ->get()
            ->map(fn (PaymentMethod $method) => [
                'name' => $method->name,
                'revenue' => (float) Payment::where('status', Payment::STATUS_SUCCESS)
                    ->where('method_id', $method->id)
                    ->where('paid_at', '>=', $from)
                    ->where('paid_at', '<=', $to)
                    ->sum('amount'),
                'count' => Payment::where('method_id', $method->id)
                    ->where('status', Payment::STATUS_SUCCESS)
                    ->where('paid_at', '>=', $from)
                    ->where('paid_at', '<=', $to)
                    ->count(),
            ]);

        $monthly = collect(range(5, 0))->map(function (int $offset) {
            $month = now()->subMonths($offset);

            return [
                'label' => $month->format('M Y'),
                'revenue' => (float) Payment::where('status', Payment::STATUS_SUCCESS)
                    ->whereBetween('paid_at', [$month->startOfMonth(), $month->endOfMonth()])
                    ->sum('amount'),
            ];
        });

        $stats = [
            'total_revenue' => (float) Payment::where('status', Payment::STATUS_SUCCESS)->sum('amount'),
            'success_payments' => Payment::where('status', Payment::STATUS_SUCCESS)->count(),
            'refunded' => (float) \App\Models\Refund::where('status', 'approved')->sum('amount'),
            'avg_ticket' => 0.0,
        ];

        $avgTicket = Payment::where('status', Payment::STATUS_SUCCESS)
            ->where('paid_at', '>=', now()->startOfMonth())
            ->avg('amount');

        $stats['avg_ticket'] = (float) $avgTicket;

        return view('billing.revenue', compact('stats', 'byBranch', 'byPackage', 'byChannel', 'monthly'));
    }
}
