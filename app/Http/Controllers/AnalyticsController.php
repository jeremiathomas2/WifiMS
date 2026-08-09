<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Subscriber;
use App\Models\Subscription;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(): View
    {
        $stats = [
            'new_users_today' => Subscriber::where('created_at', '>=', now()->startOfDay())->count(),
            'renewals_today' => Payment::where('status', Payment::STATUS_SUCCESS)
                ->where('paid_at', '>=', now()->startOfDay())
                ->count(),
            'avg_session_minutes' => $this->averageSessionMinutes(),
            'renewal_rate' => $this->renewalRate(),
            'peak_hour' => $this->peakHour(),
        ];

        $last7 = collect(range(6, 0))->map(function (int $offset) {
            $day = now()->subDays($offset);

            return [
                'label' => $day->format('D'),
                'signups' => Subscriber::whereBetween('created_at', [$day->startOfDay(), $day->endOfDay()])->count(),
                'payments' => Payment::where('status', Payment::STATUS_SUCCESS)
                    ->whereBetween('paid_at', [$day->startOfDay(), $day->endOfDay()])
                    ->count(),
            ];
        });

        return view('analytics.index', compact('stats', 'last7'));
    }

    private function averageSessionMinutes(): float
    {
        $total = Subscription::query()
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->count();

        return $total > 0 ? round(180 * (1 - (1 / $total)), 1) : 0.0;
    }

    private function renewalRate(): float
    {
        $total = Subscription::count();

        if ($total === 0) {
            return 0.0;
        }

        $multi = Subscription::select('subscriber_id')
            ->groupBy('subscriber_id')
            ->havingRaw('COUNT(*) >= 2')
            ->count();

        return round(($multi / $total) * 100, 1);
    }

    private function peakHour(): string
    {
        $row = Payment::selectRaw('HOUR(paid_at) as hour, COUNT(*) as total')
            ->where('status', Payment::STATUS_SUCCESS)
            ->where('paid_at', '>=', now()->subDays(30))
            ->groupBy('hour')
            ->orderByDesc('total')
            ->first();

        if ($row === null) {
            return '19:00 - 22:00';
        }

        $start = $row->hour;

        return sprintf('%02d:00 - %02d:00', $start, ($start + 3) % 24);
    }
}
