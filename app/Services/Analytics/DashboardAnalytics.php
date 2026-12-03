<?php

namespace App\Services\Analytics;

use App\Models\AccessPoint;
use App\Models\Branch;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Refund;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\Subscription;
use App\Models\UsageSnapshot;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardAnalytics
{
    public const RANGES = [7, 30, 90, 365];

    public function ranges(): array
    {
        return self::RANGES;
    }

    /**
     * Backwards-compatible entry point used by the original dashboard route.
     */
    public function aggregate(int $range = 30): array
    {
        if (! in_array($range, self::RANGES, true)) {
            $range = 30;
        }

        return $this->snapshot(AnalyticsPeriod::lastDays($range, $range));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function snapshot(AnalyticsPeriod $period, array $filters = [], bool $force = false): array
    {
        $filters = $this->normaliseFilters($filters);
        $key = 'dashboard.analytics.v2.'.sha1(json_encode([
            'start' => $period->start->toIso8601String(),
            'end' => $period->end->toIso8601String(),
            'previous_start' => $period->previousStart()->toIso8601String(),
            'previous_end' => $period->previousEnd()->toIso8601String(),
            'grouping' => $period->grouping(),
            'legacy_range' => $period->legacyRange,
            'filters' => $filters,
        ]));

        if ($force) {
            Cache::forget($key);
        }

        return Cache::remember($key, 60, fn (): array => $this->buildSnapshot($period, $filters));
    }

    /**
     * @return array<string, mixed>
     */
    public function live(): array
    {
        return Cache::remember('dashboard.live.v2', 30, function (): array {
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
                ])
                ->values()
                ->all();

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

    /**
     * @return array<string, mixed>
     */
    public function filterOptions(): array
    {
        return [
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'packages' => Package::query()->orderBy('name')->get(['id', 'name', 'is_active']),
            'methods' => PaymentMethod::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => [
                Payment::STATUS_PENDING,
                Payment::STATUS_SUCCESS,
                Payment::STATUS_FAILED,
                Payment::STATUS_REFUNDED,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function buildSnapshot(AnalyticsPeriod $period, array $filters): array
    {
        $start = $period->start;
        $end = $period->end;
        $previousStart = $period->previousStart();
        $previousEnd = $period->previousEnd();
        $grouping = $period->grouping();
        $buckets = $period->buckets();
        $previousBuckets = $period->previousBuckets();
        $labels = array_column($buckets, 'label');

        $revenueCurrent = $this->series(
            $this->paymentQuery($filters)->where('status', Payment::STATUS_SUCCESS),
            'paid_at',
            'SUM(amount)',
            $buckets,
            $grouping,
        );
        $revenuePrevious = $this->series(
            $this->paymentQuery($filters)->where('status', Payment::STATUS_SUCCESS),
            'paid_at',
            'SUM(amount)',
            $previousBuckets,
            $grouping,
        );
        $paymentsCurrent = $this->series(
            $this->paymentQuery($filters)->where('status', Payment::STATUS_SUCCESS),
            'paid_at',
            'COUNT(*)',
            $buckets,
            $grouping,
        );
        $paymentsPrevious = $this->series(
            $this->paymentQuery($filters)->where('status', Payment::STATUS_SUCCESS),
            'paid_at',
            'COUNT(*)',
            $previousBuckets,
            $grouping,
        );
        $attemptsCurrent = $this->series(
            $this->paymentQuery($filters),
            'paid_at',
            'COUNT(*)',
            $buckets,
            $grouping,
        );
        $attemptsPrevious = $this->series(
            $this->paymentQuery($filters),
            'paid_at',
            'COUNT(*)',
            $previousBuckets,
            $grouping,
        );
        $signupsCurrent = $this->series(
            $this->subscriberQuery($filters),
            'created_at',
            'COUNT(*)',
            $buckets,
            $grouping,
        );
        $signupsPrevious = $this->series(
            $this->subscriberQuery($filters),
            'created_at',
            'COUNT(*)',
            $previousBuckets,
            $grouping,
        );

        $bucketCount = count($buckets);
        $revenuePrevious = $this->alignSeries($revenuePrevious, $bucketCount);
        $paymentsPrevious = $this->alignSeries($paymentsPrevious, $bucketCount);
        $attemptsPrevious = $this->alignSeries($attemptsPrevious, $bucketCount);
        $signupsPrevious = $this->alignSeries($signupsPrevious, $bucketCount);

        $revenueTotal = round(array_sum($revenueCurrent), 2);
        $revenuePreviousTotal = round(array_sum($revenuePrevious), 2);
        $successfulPayments = (int) array_sum($paymentsCurrent);
        $successfulPaymentsPrevious = (int) array_sum($paymentsPrevious);
        $attempts = (int) array_sum($attemptsCurrent);
        $attemptsPrevious = (int) array_sum($attemptsPrevious);
        $newSubscribers = (int) array_sum($signupsCurrent);
        $newSubscribersPrevious = (int) array_sum($signupsPrevious);
        $activeAsOf = $end->greaterThan(now()) ? now() : $end;
        $activeSubscriptions = $this->activeSubscriptionsAt($activeAsOf, $filters);
        $activeSubscriptionsPrevious = $this->activeSubscriptionsAt($previousEnd, $filters);
        $successRate = $attempts > 0 ? round(($successfulPayments / $attempts) * 100, 1) : 0.0;
        $successRatePrevious = $attemptsPrevious > 0 ? round(($successfulPaymentsPrevious / $attemptsPrevious) * 100, 1) : 0.0;
        $avgTicket = $successfulPayments > 0 ? round($revenueTotal / $successfulPayments, 2) : 0.0;
        $avgTicketPrevious = $successfulPaymentsPrevious > 0 ? round($revenuePreviousTotal / $successfulPaymentsPrevious, 2) : 0.0;
        $successRateSeries = $this->ratioSeries($paymentsCurrent, $attemptsCurrent, 100);
        $avgTicketSeries = $this->ratioSeries($revenueCurrent, $paymentsCurrent, 1);

        $expiring = $this->expiringSummary($filters);
        $network = $this->networkSummary();
        $methods = $this->methodBreakdown($start, $end, $filters);
        $packageBreakdown = $this->packageBreakdown($filters);
        $packageTable = $this->packageTable($period, $filters);
        $branchTable = $this->branchTable($period, $filters);
        $heatmap = $this->heatmap($start, $end, $filters);

        $kpis = [
            'revenue' => $this->kpi($revenueTotal, $revenuePreviousTotal, 'currency', $revenueCurrent),
            'successful_payments' => $this->kpi($successfulPayments, $successfulPaymentsPrevious, 'number', $paymentsCurrent),
            'new_subscribers' => $this->kpi($newSubscribers, $newSubscribersPrevious, 'number', $signupsCurrent),
            'active_subscriptions' => $this->kpi($activeSubscriptions, $activeSubscriptionsPrevious, 'number'),
            'success_rate' => $this->kpi($successRate, $successRatePrevious, 'percent', $successRateSeries),
            'average_ticket' => $this->kpi($avgTicket, $avgTicketPrevious, 'currency', $avgTicketSeries),
        ];

        $insights = $this->insights(
            $revenueTotal,
            $revenuePreviousTotal,
            $packageTable,
            $branchTable,
            $heatmap,
            $labels,
            $revenueCurrent,
            $expiring,
            $filters,
        );

        return [
            'ok' => true,
            'range' => $period->legacyRange ?? $period->days(),
            'legacy' => $period->legacyRange !== null,
            'meta' => [
                'preset' => $period->preset,
                'label' => $period->label,
                'from' => $start->toIso8601String(),
                'to' => $end->toIso8601String(),
                'from_date' => $start->toDateString(),
                'to_date' => $end->toDateString(),
                'previous_from' => $previousStart->toIso8601String(),
                'previous_to' => $previousEnd->toIso8601String(),
                'previous_label' => $previousStart->format('M j, Y').' – '.$previousEnd->format('M j, Y'),
                'grouping' => $grouping,
                'currency' => config('payment.currency', 'TZS'),
                'generated_at' => now()->toIso8601String(),
                'filters' => $filters,
            ],
            'filters' => $filters,
            'kpis' => $kpis,
            'revenue' => [
                'labels' => $labels,
                'current' => $revenueCurrent,
                'previous' => $revenuePrevious,
                'total' => $revenueTotal,
                'previous_total' => $revenuePreviousTotal,
            ],
            'payments' => [
                'labels' => $labels,
                'current' => $paymentsCurrent,
                'previous' => $paymentsPrevious,
                'attempts' => $attemptsCurrent,
                'attempts_previous' => $attemptsPrevious,
                'total' => $successfulPayments,
                'previous_total' => $successfulPaymentsPrevious,
            ],
            'activity' => [
                'labels' => $labels,
                'signups' => $signupsCurrent,
                'signups_previous' => $signupsPrevious,
                'payments' => $paymentsCurrent,
                'attempts' => $attemptsCurrent,
                'total' => $newSubscribers + $attempts,
            ],
            'signups' => [
                'labels' => $labels,
                'values' => $signupsCurrent,
                'previous' => $signupsPrevious,
                'total' => $newSubscribers,
                'previous_total' => $newSubscribersPrevious,
            ],
            'methods' => $methods,
            'packages' => $packageBreakdown,
            'expiring' => $expiring,
            'network' => $network,
            'distributions' => [
                'payment_status' => $this->paymentStatusDistribution($start, $end, $filters),
                'subscription_status' => $this->subscriptionStatusDistribution($filters),
                'subscriber_status' => $this->subscriberStatusDistribution($filters),
                'methods' => $methods,
                'packages' => $packageBreakdown,
            ],
            'heatmap' => $heatmap,
            'insights' => $insights,
            'tables' => [
                'packages' => $packageTable,
                'branches' => $branchTable,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function paymentQuery(array $filters): Builder
    {
        return Payment::query()
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['package_id'] ?? null, fn (Builder $q, int $packageId) => $q->where('package_id', $packageId))
            ->when($filters['method_id'] ?? null, fn (Builder $q, int $methodId) => $q->where('method_id', $methodId))
            ->when($filters['branch_id'] ?? null, fn (Builder $q, int $branchId) => $q->whereHas(
                'subscriber',
                fn (Builder $subscriber) => $subscriber->where('branch_id', $branchId),
            ));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function subscriberQuery(array $filters): Builder
    {
        return Subscriber::query()
            ->when($filters['branch_id'] ?? null, fn (Builder $q, int $branchId) => $q->where('branch_id', $branchId))
            ->when($filters['package_id'] ?? null, fn (Builder $q, int $packageId) => $q->whereHas(
                'subscriptions',
                fn (Builder $subscription) => $subscription->where('package_id', $packageId),
            ));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function subscriptionQuery(array $filters): Builder
    {
        return Subscription::query()
            ->when($filters['package_id'] ?? null, fn (Builder $q, int $packageId) => $q->where('package_id', $packageId))
            ->when($filters['branch_id'] ?? null, fn (Builder $q, int $branchId) => $q->whereHas(
                'subscriber',
                fn (Builder $subscriber) => $subscriber->where('branch_id', $branchId),
            ));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function activeSubscriptionsAt(CarbonInterface $at, array $filters): int
    {
        return $this->subscriptionQuery($filters)
            ->where('status', 'active')
            ->where('starts_at', '<=', $at)
            ->where('expires_at', '>', $at)
            ->count();
    }

    /**
     * @param  array<int, array{key:string,label:string,start:CarbonInterface,end:CarbonInterface}>  $buckets
     * @return array<int, float>
     */
    private function series(Builder $query, string $timestampColumn, string $aggregate, array $buckets, string $grouping): array
    {
        if ($buckets === []) {
            return [];
        }

        $from = $buckets[0]['start'];
        $to = $buckets[array_key_last($buckets)]['end'];
        $expression = $this->dateExpression($timestampColumn, $grouping === 'hour' ? 'hour' : 'day');

        $rows = $query
            ->whereBetween($timestampColumn, [$from, $to])
            ->selectRaw("{$expression} as bucket, {$aggregate} as aggregate")
            ->groupBy(DB::raw($expression))
            ->pluck('aggregate', 'bucket');

        $values = [];

        foreach ($buckets as $bucket) {
            $total = 0.0;

            if ($grouping === 'hour') {
                $total = (float) ($rows[$bucket['start']->format('Y-m-d H:00')] ?? 0);
            } else {
                $cursor = $bucket['start']->startOfDay();
                $last = $bucket['end']->startOfDay();

                while ($cursor->lessThanOrEqualTo($last)) {
                    $total += (float) ($rows[$cursor->format('Y-m-d')] ?? 0);
                    $cursor = $cursor->addDay();
                }
            }

            $values[] = $total;
        }

        return $values;
    }

    private function dateExpression(string $column, string $grouping): string
    {
        $driver = DB::connection()->getDriverName();

        if ($grouping === 'hour') {
            return match ($driver) {
                'pgsql' => "to_char({$column}, 'YYYY-MM-DD HH24:00')",
                'sqlite' => "strftime('%Y-%m-%d %H:00', {$column})",
                default => "DATE_FORMAT({$column}, '%Y-%m-%d %H:00')",
            };
        }

        return match ($driver) {
            'pgsql' => "to_char({$column}, 'YYYY-MM-DD')",
            'sqlite' => "strftime('%Y-%m-%d', {$column})",
            default => "DATE_FORMAT({$column}, '%Y-%m-%d')",
        };
    }

    /**
     * Align an equal-length previous period to the current bucket count. Some
     * calendar groupings (notably months) can produce one extra bucket.
     *
     * @param  array<int, float>  $values
     * @return array<int, float>
     */
    private function alignSeries(array $values, int $count): array
    {
        if (count($values) === $count) {
            return $values;
        }

        if (count($values) > $count) {
            return array_slice($values, -$count);
        }

        return array_pad($values, $count, 0.0);
    }

    /**
     * @param  array<int, float>  $values
     * @return array<int, float>
     */
    private function ratioSeries(array $values, array $denominator, int $multiplier = 100): array
    {
        $result = [];

        foreach ($values as $index => $value) {
            $base = $denominator[$index] ?? 0;
            $result[] = $base > 0 ? round(($value / $base) * $multiplier, 2) : 0.0;
        }

        return $result;
    }

    /**
     * @param  array<int, float>|null  $sparkline
     * @return array<string, mixed>
     */
    private function kpi(float|int $value, float|int $previous, string $format, ?array $sparkline = null): array
    {
        $change = null;

        if ((float) $previous !== 0.0) {
            $change = round((((float) $value - (float) $previous) / abs((float) $previous)) * 100, 1);
        } elseif ((float) $value > 0) {
            $change = null;
        }

        $trend = 'flat';

        if ($change !== null && $change > 0.05) {
            $trend = 'up';
        } elseif ($change !== null && $change < -0.05) {
            $trend = 'down';
        }

        return [
            'value' => $format === 'currency' ? round((float) $value, 2) : ($format === 'percent' ? round((float) $value, 1) : (int) $value),
            'previous' => $format === 'currency' ? round((float) $previous, 2) : ($format === 'percent' ? round((float) $previous, 1) : (int) $previous),
            'change' => $change,
            'trend' => $trend,
            'format' => $format,
            'sparkline' => $sparkline ?? [],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{today:int,week:int,next30:int}
     */
    private function expiringSummary(array $filters): array
    {
        $today = now()->startOfDay();
        $weekEnd = now()->addDays(6)->endOfDay();
        $monthEnd = now()->addDays(29)->endOfDay();

        return [
            'today' => $this->subscriptionQuery($filters)
                ->where('status', 'active')
                ->whereBetween('expires_at', [$today, now()->endOfDay()])
                ->count(),
            'week' => $this->subscriptionQuery($filters)
                ->where('status', 'active')
                ->whereBetween('expires_at', [$today, $weekEnd])
                ->count(),
            'next30' => $this->subscriptionQuery($filters)
                ->where('status', 'active')
                ->whereBetween('expires_at', [$today, $monthEnd])
                ->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array{name:string,amount:float,count:int}>
     */
    private function methodBreakdown(CarbonInterface $start, CarbonInterface $end, array $filters): array
    {
        return $this->paymentQuery($filters)
            ->select('method_name', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as count'))
            ->where('status', Payment::STATUS_SUCCESS)
            ->whereBetween('paid_at', [$start, $end])
            ->groupBy('method_name')
            ->orderByDesc('total')
            ->get()
            ->map(fn (Payment $payment) => [
                'name' => $payment->method_name ?: 'Unknown',
                'amount' => (float) $payment->total,
                'count' => (int) $payment->count,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array{name:string,active:int,total:int}>
     */
    private function packageBreakdown(array $filters): array
    {
        $total = $this->subscriptionQuery($filters)
            ->select('package_id', DB::raw('COUNT(*) as total'))
            ->groupBy('package_id')
            ->pluck('total', 'package_id');

        $active = $this->subscriptionQuery($filters)
            ->select('package_id', DB::raw('COUNT(*) as active'))
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->groupBy('package_id')
            ->pluck('active', 'package_id');

        $packages = Package::query()
            ->whereIn('id', $total->keys())
            ->pluck('name', 'id');

        return $total
            ->map(fn ($count, $packageId) => [
                'id' => (int) $packageId,
                'name' => $packages[$packageId] ?? '—',
                'active' => (int) ($active[$packageId] ?? 0),
                'total' => (int) $count,
            ])
            ->sortByDesc('total')
            ->take(8)
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    private function packageTable(AnalyticsPeriod $period, array $filters): array
    {
        $packages = Package::query()
            ->when($filters['package_id'] ?? null, fn (Builder $q, int $packageId) => $q->where('id', $packageId))
            ->orderBy('name')
            ->get(['id', 'name', 'price']);

        $subscriptions = $this->subscriptionQuery($filters)
            ->whereBetween('starts_at', [$period->start, $period->end])
            ->select('package_id', DB::raw('COUNT(*) as total'))
            ->groupBy('package_id')
            ->pluck('total', 'package_id');

        $active = $this->subscriptionQuery($filters)
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->select('package_id', DB::raw('COUNT(*) as total'))
            ->groupBy('package_id')
            ->pluck('total', 'package_id');

        $revenue = $this->paymentQuery($filters)
            ->where('status', Payment::STATUS_SUCCESS)
            ->whereBetween('paid_at', [$period->start, $period->end])
            ->select('package_id', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as transactions'))
            ->groupBy('package_id')
            ->get()
            ->keyBy('package_id');

        $previousRevenue = $this->paymentQuery($filters)
            ->where('status', Payment::STATUS_SUCCESS)
            ->whereBetween('paid_at', [$period->previousStart(), $period->previousEnd()])
            ->select('package_id', DB::raw('SUM(amount) as total'))
            ->groupBy('package_id')
            ->pluck('total', 'package_id');

        $totalRevenue = (float) $this->paymentQuery($filters)
            ->where('status', Payment::STATUS_SUCCESS)
            ->whereBetween('paid_at', [$period->start, $period->end])
            ->sum('amount');

        return $packages->map(function (Package $package) use ($subscriptions, $active, $revenue, $previousRevenue, $totalRevenue) {
            $current = $revenue->get($package->id);
            $currentRevenue = (float) ($current?->total ?? 0);
            $previous = (float) ($previousRevenue[$package->id] ?? 0);
            $transactions = (int) ($current?->transactions ?? 0);
            $growth = $previous > 0
                ? round((($currentRevenue - $previous) / $previous) * 100, 1)
                : ($currentRevenue > 0 ? null : 0.0);

            return [
                'name' => $package->name,
                'subscribers' => (int) ($subscriptions[$package->id] ?? 0),
                'active' => (int) ($active[$package->id] ?? 0),
                'revenue' => $currentRevenue,
                'previous_revenue' => $previous,
                'transactions' => $transactions,
                'average_ticket' => $transactions > 0 ? round($currentRevenue / $transactions, 2) : 0.0,
                'share' => $totalRevenue > 0 ? round(($currentRevenue / $totalRevenue) * 100, 1) : 0.0,
                'growth' => $growth,
            ];
        })
            ->sortByDesc('revenue')
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    private function branchTable(AnalyticsPeriod $period, array $filters): array
    {
        $branches = Branch::query()
            ->when($filters['branch_id'] ?? null, fn (Builder $q, int $branchId) => $q->where('id', $branchId))
            ->orderBy('name')
            ->get(['id', 'name']);

        $revenue = Payment::query()
            ->join('subscribers', 'payments.subscriber_id', '=', 'subscribers.id')
            ->whereNull('subscribers.deleted_at')
            ->where('payments.status', Payment::STATUS_SUCCESS)
            ->whereBetween('payments.paid_at', [$period->start, $period->end])
            ->when($filters['package_id'] ?? null, fn (Builder $q, int $packageId) => $q->where('payments.package_id', $packageId))
            ->when($filters['method_id'] ?? null, fn (Builder $q, int $methodId) => $q->where('payments.method_id', $methodId))
            ->when($filters['branch_id'] ?? null, fn (Builder $q, int $branchId) => $q->where('subscribers.branch_id', $branchId))
            ->selectRaw('subscribers.branch_id as branch_id, SUM(payments.amount) as revenue, COUNT(*) as transactions')
            ->groupBy('subscribers.branch_id')
            ->get()
            ->keyBy('branch_id');

        $previous = Payment::query()
            ->join('subscribers', 'payments.subscriber_id', '=', 'subscribers.id')
            ->whereNull('subscribers.deleted_at')
            ->where('payments.status', Payment::STATUS_SUCCESS)
            ->whereBetween('payments.paid_at', [$period->previousStart(), $period->previousEnd()])
            ->when($filters['package_id'] ?? null, fn (Builder $q, int $packageId) => $q->where('payments.package_id', $packageId))
            ->when($filters['method_id'] ?? null, fn (Builder $q, int $methodId) => $q->where('payments.method_id', $methodId))
            ->when($filters['branch_id'] ?? null, fn (Builder $q, int $branchId) => $q->where('subscribers.branch_id', $branchId))
            ->selectRaw('subscribers.branch_id as branch_id, SUM(payments.amount) as revenue')
            ->groupBy('subscribers.branch_id')
            ->pluck('revenue', 'branch_id');

        $subscribers = Subscriber::query()
            ->when($filters['branch_id'] ?? null, fn (Builder $q, int $branchId) => $q->where('branch_id', $branchId))
            ->when($filters['package_id'] ?? null, fn (Builder $q, int $packageId) => $q->whereHas(
                'subscriptions',
                fn (Builder $subscription) => $subscription->where('package_id', $packageId),
            ))
            ->select('branch_id', DB::raw('COUNT(*) as total'))
            ->groupBy('branch_id')
            ->pluck('total', 'branch_id');

        $active = Subscription::query()
            ->join('subscribers', 'subscriptions.subscriber_id', '=', 'subscribers.id')
            ->whereNull('subscribers.deleted_at')
            ->where('subscriptions.status', 'active')
            ->where('subscriptions.expires_at', '>', now())
            ->when($filters['branch_id'] ?? null, fn (Builder $q, int $branchId) => $q->where('subscribers.branch_id', $branchId))
            ->when($filters['package_id'] ?? null, fn (Builder $q, int $packageId) => $q->where('subscriptions.package_id', $packageId))
            ->selectRaw('subscribers.branch_id as branch_id, COUNT(*) as total')
            ->groupBy('subscribers.branch_id')
            ->pluck('total', 'branch_id');

        $totalRevenue = (float) $revenue->sum('revenue');

        return $branches->map(function (Branch $branch) use ($revenue, $previous, $subscribers, $active, $totalRevenue) {
            $row = $revenue->get($branch->id);
            $currentRevenue = (float) ($row?->revenue ?? 0);
            $previousRevenue = (float) ($previous[$branch->id] ?? 0);

            return [
                'name' => $branch->name,
                'subscribers' => (int) ($subscribers[$branch->id] ?? 0),
                'active' => (int) ($active[$branch->id] ?? 0),
                'revenue' => $currentRevenue,
                'previous_revenue' => $previousRevenue,
                'transactions' => (int) ($row?->transactions ?? 0),
                'share' => $totalRevenue > 0 ? round(($currentRevenue / $totalRevenue) * 100, 1) : 0.0,
                'growth' => $previousRevenue > 0
                    ? round((($currentRevenue - $previousRevenue) / $previousRevenue) * 100, 1)
                    : ($currentRevenue > 0 ? null : 0.0),
            ];
        })
            ->sortByDesc('revenue')
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{labels:array<int,string>,values:array<int,int>,amounts:array<int,float>,total:int}
     */
    private function paymentStatusDistribution(CarbonInterface $start, CarbonInterface $end, array $filters): array
    {
        $rows = $this->paymentQuery($filters)
            ->whereBetween('paid_at', [$start, $end])
            ->selectRaw('status, COUNT(*) as total, SUM(amount) as amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $labels = [Payment::STATUS_SUCCESS, Payment::STATUS_PENDING, Payment::STATUS_FAILED, Payment::STATUS_REFUNDED];
        $values = [];
        $amounts = [];

        foreach ($labels as $label) {
            $values[] = (int) ($rows[$label]->total ?? 0);
            $amounts[] = (float) ($rows[$label]->amount ?? 0);
        }

        return [
            'labels' => array_map(fn (string $label) => ucfirst($label), $labels),
            'values' => $values,
            'amounts' => $amounts,
            'total' => array_sum($values),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{labels:array<int,string>,values:array<int,int>,total:int}
     */
    private function subscriptionStatusDistribution(array $filters): array
    {
        $rows = $this->subscriptionQuery($filters)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $labels = ['active', 'expired', 'void'];

        return [
            'labels' => array_map(fn (string $label) => ucfirst($label), $labels),
            'values' => array_map(fn (string $label) => (int) ($rows[$label] ?? 0), $labels),
            'total' => (int) $rows->sum(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{labels:array<int,string>,values:array<int,int>,total:int}
     */
    private function subscriberStatusDistribution(array $filters): array
    {
        $rows = $this->subscriberQuery($filters)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $labels = ['active', 'expired', 'suspended'];

        return [
            'labels' => array_map(fn (string $label) => ucfirst($label), $labels),
            'values' => array_map(fn (string $label) => (int) ($rows[$label] ?? 0), $labels),
            'total' => (int) $rows->sum(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{labels:array<int,string>,series:array<int,array{name:string,data:array<int,int>}>,max:int}
     */
    private function heatmap(CarbonInterface $start, CarbonInterface $end, array $filters): array
    {
        $driver = DB::connection()->getDriverName();

        $dayExpression = match ($driver) {
            'sqlite' => "(CAST(strftime('%w', paid_at) AS INTEGER) + 6) % 7",
            'pgsql' => "EXTRACT(ISODOW FROM paid_at)::int - 1",
            default => "(DAYOFWEEK(paid_at) + 5) % 7",
        };
        $hourExpression = match ($driver) {
            'sqlite' => "CAST(strftime('%H', paid_at) AS INTEGER)",
            'pgsql' => "EXTRACT(HOUR FROM paid_at)::int",
            default => 'HOUR(paid_at)',
        };

        $rows = $this->paymentQuery($filters)
            ->whereBetween('paid_at', [$start, $end])
            ->selectRaw("{$dayExpression} as dow, {$hourExpression} as hour, COUNT(*) as total")
            ->groupBy(DB::raw($dayExpression), DB::raw($hourExpression))
            ->get();

        $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        $hours = array_map(fn (int $hour) => str_pad((string) $hour, 2, '0', STR_PAD_LEFT), range(0, 23));
        $matrix = array_fill(0, 7, array_fill(0, 24, 0));
        $max = 0;

        foreach ($rows as $row) {
            $day = max(0, min(6, (int) $row->dow));
            $hour = max(0, min(23, (int) $row->hour));
            $total = (int) $row->total;
            $matrix[$day][$hour] = $total;
            $max = max($max, $total);
        }

        $series = [];

        foreach ($days as $index => $day) {
            $series[] = ['name' => $day, 'data' => $matrix[$index]];
        }

        return ['labels' => $hours, 'series' => $series, 'max' => $max];
    }

    /**
     * @param  array<int, array<string, mixed>>  $packages
     * @param  array<int, array<string, mixed>>  $branches
     * @param  array{labels:array<int,string>,series:array<int,array{name:string,data:array<int,int>}>,max:int}  $heatmap
     * @param  array<int, string>  $labels
     * @param  array<int, float>  $revenue
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    private function insights(
        float $revenue,
        float $previousRevenue,
        array $packages,
        array $branches,
        array $heatmap,
        array $labels,
        array $revenueSeries,
        array $expiring,
        array $filters,
    ): array {
        $growth = $previousRevenue > 0 ? round((($revenue - $previousRevenue) / $previousRevenue) * 100, 1) : null;
        $topPackage = collect($packages)->first();
        $topBranch = collect($branches)->first();
        $bestIndex = null;
        $bestValue = 0.0;

        foreach ($revenueSeries as $index => $value) {
            if ($value > $bestValue) {
                $bestValue = $value;
                $bestIndex = $index;
            }
        }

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

        return [
            [
                'label' => 'Revenue trend',
                'value' => $growth === null ? 'New activity' : ($growth >= 0 ? '+' : '').$growth.'%',
                'detail' => $growth === null ? 'No previous revenue to compare' : 'Compared with the previous period',
                'tone' => $growth !== null && $growth < 0 ? 'negative' : 'positive',
                'icon' => $growth !== null && $growth < 0 ? 'fa-arrow-trend-down' : 'fa-arrow-trend-up',
            ],
            [
                'label' => 'Top package',
                'value' => $topPackage['name'] ?? 'No package revenue',
                'detail' => $topPackage ? ($topPackage['transactions'].' transactions · '.number_format($topPackage['revenue'], 0).' revenue') : 'No successful payments in this period',
                'tone' => 'neutral',
                'icon' => 'fa-box',
            ],
            [
                'label' => 'Top branch',
                'value' => $topBranch['name'] ?? 'No branch activity',
                'detail' => $topBranch ? ($topBranch['subscribers'].' subscribers · '.number_format($topBranch['revenue'], 0).' revenue') : 'No branch revenue in this period',
                'tone' => 'neutral',
                'icon' => 'fa-building',
            ],
            [
                'label' => 'Peak activity',
                'value' => $peakDay && $peakHour ? $peakDay.' '.$peakHour.':00' : 'No activity yet',
                'detail' => $peakTotal > 0 ? $peakTotal.' payments in that hour' : 'Activity will appear here when payments are recorded',
                'tone' => 'neutral',
                'icon' => 'fa-clock',
            ],
            [
                'label' => 'Best revenue period',
                'value' => $bestIndex !== null ? ($labels[$bestIndex] ?? '—') : 'No revenue yet',
                'detail' => $bestValue > 0 ? number_format($bestValue, 0).' collected' : 'No successful payments in this range',
                'tone' => 'neutral',
                'icon' => 'fa-chart-line',
            ],
            [
                'label' => 'Expiring this week',
                'value' => (string) $expiring['week'],
                'detail' => $expiring['today'].' expire today · '.$expiring['next30'].' in the next 30 days',
                'tone' => $expiring['week'] > 0 ? 'warning' : 'neutral',
                'icon' => 'fa-hourglass-half',
            ],
            [
                'label' => 'Pending refunds',
                'value' => (string) Refund::query()->where('status', 'pending')->count(),
                'detail' => 'Requires administrator review',
                'tone' => 'warning',
                'icon' => 'fa-rotate-left',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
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

    /**
     * @return array{labels:array<int,string>,up:array<int,float>,down:array<int,float>,present:bool}
     */
    private function throughputSeries(): array
    {
        $driver = DB::connection()->getDriverName();
        $expression = match ($driver) {
            'pgsql' => "to_char(captured_at, 'YYYY-MM-DD HH24:00')",
            'sqlite' => "strftime('%Y-%m-%d %H:00', captured_at)",
            default => "DATE_FORMAT(captured_at, '%Y-%m-%d %H:00')",
        };

        $start = now()->subHours(24)->startOfHour();

        $rows = UsageSnapshot::query()
            ->selectRaw("{$expression} as hour")
            ->selectRaw('AVG(speed_mbps_up) as up')
            ->selectRaw('AVG(speed_mbps_down) as down')
            ->where('captured_at', '>=', $start)
            ->whereNotNull('speed_mbps_up')
            ->groupBy(DB::raw($expression))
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

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function normaliseFilters(array $filters): array
    {
        return [
            'branch_id' => isset($filters['branch_id']) && $filters['branch_id'] !== '' ? (int) $filters['branch_id'] : null,
            'package_id' => isset($filters['package_id']) && $filters['package_id'] !== '' ? (int) $filters['package_id'] : null,
            'method_id' => isset($filters['method_id']) && $filters['method_id'] !== '' ? (int) $filters['method_id'] : null,
            'status' => $filters['status'] ?? null,
        ];
    }
}
