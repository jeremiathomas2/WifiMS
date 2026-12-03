<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Payment;
use App\Models\Subscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SubscriptionOverviewController extends Controller
{
    public function index(Request $request): View
    {
        $packages = Package::withCount('subscriptions')->get();

        $activeByDuration = Subscription::query()
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->with('package')
            ->get()
            ->groupBy(fn (Subscription $s) => $s->package?->duration_unit ?? 'other')
            ->map->count();

        $stats = [
            'active_packages' => $packages->where('is_active', true)->count(),
            'daily_users' => $activeByDuration->get('day', 0),
            'weekly_users' => $activeByDuration->get('week', 0),
            'monthly_users' => $activeByDuration->get('month', 0),
        ];

        $activeByPackage = Subscription::query()
            ->selectRaw('package_id, COUNT(*) as total')
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->groupBy('package_id')
            ->pluck('total', 'package_id');

        $repeatByPackage = Subscription::query()
            ->select('package_id')
            ->where('package_id', '!=', null)
            ->selectRaw('package_id, COUNT(DISTINCT subscriber_id) as distinct_subscribers, COUNT(*) as total')
            ->groupBy('package_id')
            ->having('total', '>=', 2)
            ->get()
            ->keyBy('package_id');

        $avgRevenueByPackage = Payment::query()
            ->where('status', Payment::STATUS_SUCCESS)
            ->where('package_id', '!=', null)
            ->selectRaw('package_id, AVG(amount) as avg_revenue')
            ->groupBy('package_id')
            ->pluck('avg_revenue', 'package_id');

        $rows = $packages->map(function (Package $package) use ($activeByPackage, $repeatByPackage, $avgRevenueByPackage) {
            $subscriptionCount = $package->subscriptions_count;
            $repeat = $repeatByPackage->get($package->id);

            $renewalRate = $subscriptionCount > 0 && $repeat !== null
                ? round(($repeat->distinct_subscribers / $subscriptionCount) * 100, 1)
                : 0.0;

            return [
                'name' => $package->name,
                'subscribers' => $subscriptionCount,
                'active' => (int) $activeByPackage->get($package->id, 0),
                'avg_revenue' => (float) ($avgRevenueByPackage->get($package->id) ?? 0),
                'renewal_rate' => $renewalRate,
            ];
        });

        $subscriptions = Subscription::query()
            ->with(['subscriber', 'package'])
            ->when($request->filled('status') && in_array($request->string('status'), ['active', 'expired', 'void'], true), fn ($q) => $q->where('status', $request->string('status')))
            ->latest('expires_at')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('subscriptions.index', compact('stats', 'rows', 'subscriptions', 'packages'));
    }

    public function extend(Request $request, Subscription $subscription): RedirectResponse
    {
        $request->validate([
            'package_id' => ['required', 'exists:packages,id'],
        ]);

        $package = Package::findOrFail($request->integer('package_id'));

        $base = $subscription->expires_at->isFuture() ? $subscription->expires_at : now();
        $subscription->update([
            'starts_at' => $subscription->starts_at,
            'expires_at' => $base->copy()->add($package->duration_unit, $package->duration_value),
            'status' => 'active',
        ]);

        return redirect()
            ->route('subscriptions.index')
            ->with('status', "Subscription for {$subscription->subscriber?->name} extended by {$package->duration_label}.");
    }

    public function cancel(Subscription $subscription): RedirectResponse
    {
        if (! $subscription->isActive()) {
            return redirect()
                ->route('subscriptions.index')
                ->withErrors(['subscription' => "Subscription for {$subscription->subscriber?->name} is not active and cannot be cancelled."]);
        }

        $subscription->update(['status' => 'void']);

        return redirect()
            ->route('subscriptions.index')
            ->with('status', "Subscription for {$subscription->subscriber?->name} cancelled.");
    }

    public function destroy(Subscription $subscription): RedirectResponse
    {
        $name = $subscription->subscriber?->name ?? 'Unknown';
        $subscription->delete();

        return redirect()
            ->route('subscriptions.index')
            ->with('status', "Subscription for {$name} deleted.");
    }
}
