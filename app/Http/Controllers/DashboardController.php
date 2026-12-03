<?php

namespace App\Http\Controllers;

use App\Http\Requests\DashboardAnalyticsRequest;
use App\Models\Payment;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\Subscription;
use App\Services\Analytics\AnalyticsPeriod;
use App\Services\Analytics\DashboardAnalytics;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function index(DashboardAnalyticsRequest $request, DashboardAnalytics $analytics): View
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

        $validated = $request->validated();
        $period = AnalyticsPeriod::fromRequest($validated);
        $filters = $this->filtersFrom($validated);
        $aggregate = $analytics->snapshot($period, $filters, $request->boolean('refresh'));
        $filterOptions = $analytics->filterOptions();
        $live = $analytics->live();
        $recentPayments = Payment::with(['subscriber', 'method', 'package'])
            ->latest()
            ->limit(8)
            ->get();

        return view('dashboard.index', compact(
            'stats',
            'aggregate',
            'filterOptions',
            'live',
            'recentPayments',
            'period',
            'filters',
        ));
    }

    public function analytics(DashboardAnalyticsRequest $request, DashboardAnalytics $analytics, ?string $range = null): JsonResponse
    {
        $validated = $request->validated();
        $legacyRange = $range !== null && in_array((int) $range, DashboardAnalytics::RANGES, true)
            ? (int) $range
            : null;
        $period = $legacyRange !== null
            ? AnalyticsPeriod::fromRequest([], $legacyRange)
            : AnalyticsPeriod::fromRequest($validated);
        $filters = $this->filtersFrom($validated);

        return response()->json($analytics->snapshot($period, $filters, $request->boolean('refresh')));
    }

    public function export(DashboardAnalyticsRequest $request, DashboardAnalytics $analytics): StreamedResponse
    {
        $validated = $request->validated();
        $period = AnalyticsPeriod::fromRequest($validated);
        $filters = $this->filtersFrom($validated);
        $data = $analytics->snapshot($period, $filters);
        $dataset = (string) ($validated['dataset'] ?? 'packages');
        $rows = $dataset === 'branches' ? $data['tables']['branches'] : $data['tables']['packages'];
        $label = $dataset === 'branches' ? 'branch' : 'package';

        return response()->streamDownload(function () use ($rows, $label): void {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");

            $headers = [ucfirst($label), 'Subscribers', 'Active', 'Revenue', 'Previous Revenue', 'Transactions'];

            if ($label === 'package') {
                $headers[] = 'Average Ticket';
            }

            $headers[] = 'Share %';
            $headers[] = 'Growth %';

            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                $values = [
                    $row['name'],
                    $row['subscribers'],
                    $row['active'],
                    $row['revenue'],
                    $row['previous_revenue'],
                    $row['transactions'],
                ];

                if ($label === 'package') {
                    $values[] = $row['average_ticket'];
                }

                $values[] = $row['share'];
                $values[] = $row['growth'] ?? '';

                fputcsv($handle, array_map([$this, 'csvSafe'], $values));
            }

            fclose($handle);
        }, 'dashboard-analytics-'.$period->start->format('Y-m-d').'-to-'.$period->end->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function live(DashboardAnalytics $analytics): JsonResponse
    {
        return response()->json(['ok' => true] + $analytics->live());
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function filtersFrom(array $validated): array
    {
        return [
            'branch_id' => $validated['branch_id'] ?? null,
            'package_id' => $validated['package_id'] ?? null,
            'method_id' => $validated['method_id'] ?? null,
            'status' => $validated['status'] ?? null,
        ];
    }

    private function csvSafe(mixed $value): string
    {
        $value = (string) $value;

        // Prevent spreadsheet formula injection in exported data.
        if ($value !== '' && preg_match('/^[=+\-@]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
