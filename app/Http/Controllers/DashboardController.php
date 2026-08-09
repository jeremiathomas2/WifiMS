<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\Subscription;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $startOfMonth = now()->startOfMonth();

        $stats = [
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

        $recentPayments = Payment::with(['subscriber', 'method'])
            ->latest()
            ->limit(8)
            ->get();

        return view('dashboard.index', compact('stats', 'recentPayments'));
    }
}
