<?php

namespace App\Services\Analytics;

use App\Models\AccessPoint;
use App\Models\Payment;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\Subscription;
use App\Models\UsageSnapshot;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardAnalytics
{
    public const RANGES = [7, 30, 90, 365];

    public function ranges(): array
    {
        return self::RANGES;
    }

    public function aggregate(int $range = 30): array
    {
        if (! in_array($range, self::RANGES, true)) {
            $range = 30;
        }

        return Cache::remember("dashboard.analytics.{$range}", 60, fn () => $this->build($range));
    }

    public function live(): array
    {
        return Cache::remember('dashboard.live', 30, function (): array {
            $today = now()->startOfDay();
            $recent = Payment::with(['subscriber'])
                ->latest('paid_at')
                ->limit(5)
                ->get()
                ->map(fn (Payment $p) => [
                    'id' => $p->id,
                    'subscriber' => $p->subscriber?->name ?? '—',
                    'method' => $p->method_name,
                    'amount' => (float) $p->amount,
                    'status' => $p->status,
                    'time' => $p->paid_at?->diffForHumans(),
                ]);

            return [
                'today_revenue' => (float) Payment::query()
                    ->where('status', Payment::STATUS_SUCCESS)
                    ->where('paid_at', '>=', $today)
                    ->sum('amount'),
                'today_payments' => Payment::query()
                    ->where('status', Payment::STATUS_SUCCESS)
                    ->where('paid_at', '>=', $today)
                    ->count(),
                'active_subscribers_now' => Subscriber::query()
                    ->whereHas('subscriptions', fn ($q) => $q->where('status', 'active')->where('expires_at', '>', now()))
                    ->count(),
                'recent' => $recent,
            ];
        });
    }

    private function build(int $range): array
    {
        $periodStart = now()->subDays($range - 1)->startOfDay()->toImmutable();
        $previousStart = (clone $periodStart)->subDays($range);

        [$labels, $currentKeys, $previousKeys] = $this->dayKeys($periodStart, $range);

        $revenueByDay = $this->revenueByDay($previousStart);
        $signupsByDay = $this->signupsByDay($periodStart);

        $revenueCurrent = array_values($this->fill($currentKeys, $revenueByDay));
        $revenuePrevious = array_values($this->fill($previousKeys, $revenueByDay));
        $signups = array_values($this->fill($currentKeys, $signupsByDay));

        return [
            'range' => $range,
            'revenue' => [
                'labels' => $labels,
                'current' => $revenueCurrent,
                'previous' => $revenuePrevious,
                'total' => round(array_sum($revenueCurrent), 2),
                'previous_total' => round(array_sum($revenuePrevious), 2),
            ],
            'signups' => [
                'labels' => $labels,
                'values' => $signups,
                'total' => array_sum($signups),
            ],
            'methods' => $this->methodBreakdown($periodStart),
            'packages' => $this->packageBreakdown(),
            'expiring' => [
                'today' => Subscription::query()
                    ->where('status', 'active')
                    ->whereBetween('expires_at', [now()->startOfDay(), now()->endOfDay()])
                    ->count(),
                'week' => Subscription::query()
                    ->where('status', 'active')
                    ->whereBetween('expires_at', [now()->startOfDay(), now()->addDays(6)->endOfDay()])
                    ->count(),
            ],
            'network' => $this->networkSummary(),
        ];
    }

    private function dayKeys(CarbonInterface $periodStart, int $range): array
    {
        $labels = [];
        $current = [];
        $previous = [];

        for ($i = 0; $i < $range; $i++) {
            $day = (clone $periodStart)->addDays($i);
            $labels[] = $day->format('M j');
            $current[$day->format('Y-m-d')] = 0;
            $previous[(clone $day)->subDays($range)->format('Y-m-d')] = 0;
        }

        return [$labels, $current, $previous];
    }

    private function revenueByDay(CarbonInterface $from): array
    {
        return Payment::query()
            ->selectRaw('DATE(paid_at) as day, SUM(amount) as total')
            ->where('status', Payment::STATUS_SUCCESS)
            ->where('paid_at', '>=', $from)
            ->groupBy(DB::raw('DATE(paid_at)'))
            ->pluck('total', 'day')
            ->map(fn ($v) => (float) $v)
            ->all();
    }

    private function signupsByDay(CarbonInterface $from): array
    {
        return Subscriber::query()
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->where('created_at', '>=', $from)
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('total', 'day')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    private function fill(array $keys, array $data): array
    {
        foreach ($keys as $key => $_value) {
            $keys[$key] = $data[$key] ?? 0;
        }

        return $keys;
    }

    private function methodBreakdown(CarbonInterface $from): array
    {
        return Payment::query()
            ->select('method_name', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as count'))
            ->where('status', Payment::STATUS_SUCCESS)
            ->where('paid_at', '>=', $from)
            ->groupBy('method_name')
            ->orderByDesc('total')
            ->get()
            ->map(fn (Payment $p) => [
                'name' => $p->method_name ?: 'Unknown',
                'amount' => (float) $p->total,
                'count' => (int) $p->count,
            ])
            ->values()
            ->all();
    }

    private function packageBreakdown(): array
    {
        $total = Subscription::query()
            ->select('package_id', DB::raw('COUNT(*) as total'))
            ->groupBy('package_id')
            ->pluck('total', 'package_id');

        $active = Subscription::query()
            ->select('package_id', DB::raw('COUNT(*) as active'))
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->groupBy('package_id')
            ->pluck('active', 'package_id');

        $packages = \App\Models\Package::query()
            ->whereIn('id', $total->keys())
            ->pluck('name', 'id');

        return $total
            ->map(function ($count, $packageId) use ($active, $packages) {
                return [
                    'name' => $packages[$packageId] ?? '—',
                    'active' => (int) ($active[$packageId] ?? 0),
                    'total' => (int) $count,
                ];
            })
            ->sortByDesc('total')
            ->take(8)
            ->values()
            ->all();
    }

    private function networkSummary(): array
    {
        $routers = Router::query()->select('vendor')->get();

        return [
            'routers' => $routers->count(),
            'online' => Router::query()->where('status', 'online')->count(),
            'access_points' => AccessPoint::query()->count(),
            'access_points_online' => AccessPoint::query()->where('status', 'online')->count(),
            'active_clients' => UsageSnapshot::query()
                ->whereDate('captured_at', today())
                ->whereNotNull('subscriber_id')
                ->distinct()
                ->count('subscriber_id'),
            'throughput' => $this->throughputSeries(),
            'by_vendor' => $routers->groupBy('vendor')
                ->map(fn ($group, $vendor) => [
                    'vendor' => $vendor,
                    'count' => $group->count(),
                ])
                ->values()
                ->all(),
        ];
    }

    private function throughputSeries(): array
    {
        $hourExpression = config('database.default') === 'mysql'
            ? "DATE_FORMAT(captured_at, '%Y-%m-%d %H:00')"
            : "strftime('%Y-%m-%d %H:00', captured_at)";

        $start = now()->subHours(24)->startOfHour();

        $rows = UsageSnapshot::query()
            ->selectRaw("{$hourExpression} as hour")
            ->selectRaw('AVG(speed_mbps_up) as up')
            ->selectRaw('AVG(speed_mbps_down) as down')
            ->where('captured_at', '>=', $start)
            ->whereNotNull('speed_mbps_up')
            ->groupBy(DB::raw($hourExpression))
            ->orderBy('hour')
            ->get();

        $labels = [];
        $up = [];
        $down = [];

        for ($i = 0; $i < 24; $i++) {
            $hour = (clone $start)->addHours($i)->format('Y-m-d H:00');
            $labels[] = (clone $start)->addHours($i)->format('H:00');
            $row = $rows->firstWhere('hour', $hour);
            $up[] = round((float) ($row?->up ?? 0), 2);
            $down[] = round((float) ($row?->down ?? 0), 2);
        }

        return ['labels' => $labels, 'up' => $up, 'down' => $down, 'present' => $rows->isNotEmpty()];
    }
}