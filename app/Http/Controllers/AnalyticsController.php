<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Subscriber;
use App\Models\Subscription;
use App\Services\Analytics\AnalyticsPeriod;
use App\Services\Analytics\DashboardAnalytics;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(DashboardAnalytics $analytics): View
    {
        $period = AnalyticsPeriod::lastDays(30);
        $snapshot = $analytics->snapshot($period);
        $last7 = $analytics->snapshot(AnalyticsPeriod::lastDays(7));
        $peakHour = $this->peakHourFrom($snapshot['heatmap']);

        $stats = [
            'new_users_today' => Subscriber::where('created_at', '>=', now()->startOfDay())->count(),
            'renewals_today' => Payment::where('status', Payment::STATUS_SUCCESS)
                ->where('paid_at', '>=', now()->startOfDay())
                ->count(),
            'active_subscriptions' => $snapshot['kpis']['active_subscriptions']['value'],
            'success_rate' => $snapshot['kpis']['success_rate']['value'],
            'renewal_rate' => $this->renewalRate(),
            'peak_hour' => $peakHour,
        ];

        $chart = collect($last7['signups']['labels'])->map(fn (string $label, int $index) => [
            'label' => $label,
            'signups' => $last7['signups']['values'][$index] ?? 0,
            'payments' => $last7['payments']['current'][$index] ?? 0,
        ]);

        return view('analytics.index', compact('stats', 'chart', 'snapshot'));
    }

    private function renewalRate(): float
    {
        $subscribersWithPlans = Subscription::query()
            ->distinct()
            ->count('subscriber_id');

        if ($subscribersWithPlans === 0) {
            return 0.0;
        }

        $multi = Subscription::query()
            ->select('subscriber_id')
            ->groupBy('subscriber_id')
            ->havingRaw('COUNT(*) >= 2')
            ->get()
            ->count();

        return round(($multi / $subscribersWithPlans) * 100, 1);
    }

    /**
     * @param  array{labels:array<int,string>,series:array<int,array{name:string,data:array<int,int>}>,max:int}  $heatmap
     */
    private function peakHourFrom(array $heatmap): string
    {
        $peakDay = null;
        $peakHour = null;
        $peakTotal = 0;

        foreach ($heatmap['series'] as $day) {
            foreach ($day['data'] as $hour => $value) {
                if ($value > $peakTotal) {
                    $peakTotal = $value;
                    $peakDay = $day['name'];
                    $peakHour = $heatmap['labels'][$hour] ?? null;
                }
            }
        }

        return $peakDay !== null && $peakHour !== null
            ? $peakDay.' '.$peakHour.':00'
            : 'No activity yet';
    }
}
