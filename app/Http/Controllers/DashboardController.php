<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\Subscription;
use App\Services\Analytics\DashboardAnalytics;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(DashboardAnalytics $analytics): View
    {
        $stats = Cache::remember('dashboard.stats', 60, function (): array {
            $startOfMonth = now()->startOfMonth();

            return [
                'total_subscribers' => Subscriber::count(),
                'active_subscribers' => Subscriber::query()
                    ->whereHas('subscriptions', fn ($q) => $q->where('status', 'active')->where('expires_at', '>', now()))
                    ->count(),
                'active_subscriptions' => Subscription::query()
                    ->where('status', 'active')
                    ->where('expires_at', '>', now())
                    ->count(),
                'revenue_month' => (float) Payment::query()
                    ->where('status', Payment::STATUS_SUCCESS)
                    ->where('paid_at', '>=', $startOfMonth)
                    ->sum('amount'),
                'revenue_last_month' => (float) Payment::query()
                    ->where('status', Payment::STATUS_SUCCESS)
                    ->whereBetween('paid_at', [now()->subMonth()->startOfMonth(), $startOfMonth])
                    ->sum('amount'),
                'expiring_today' => Subscription::query()
                    ->where('status', 'active')
                    ->whereBetween('expires_at', [now()->startOfDay(), now()->endOfDay()])
                    ->count(),
                'routers' => Router::count(),
            ];
        });

        $aggregate = $analytics->aggregate((int) request('range', 30));
        $live = $analytics->live();
        $recentPayments = Payment::with(['subscriber', 'method'])
            ->latest()
            ->limit(8)
            ->get();

        return view('dashboard.index', compact('stats', 'aggregate', 'live', 'recentPayments'));
    }

    public function analytics(DashboardAnalytics $analytics, int $range = 30): JsonResponse
    {
        $aggregate = $analytics->aggregate($range);

        return response()->json([
            'ok' => true,
            'range' => $aggregate['range'],
            'revenue' => $aggregate['revenue'],
            'signups' => $aggregate['signups'],
            'methods' => $aggregate['methods'],
            'packages' => $aggregate['packages'],
            'expiring' => $aggregate['expiring'],
        ]);
    }

    public function live(DashboardAnalytics $analytics): JsonResponse
    {
        return response()->json(['ok' => true] + $analytics->live());
    }
}