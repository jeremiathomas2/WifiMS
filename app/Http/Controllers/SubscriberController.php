<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubscriberRequest;
use App\Models\Branch;
use App\Models\Subscriber;
use App\Models\Subscription;
use App\Services\Mikrotik\HotspotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriberController extends Controller
{
    public function index(Request $request): View
    {
        $subscribers = $this->query($request)
            ->with(['branch', 'subscriptions'])
            ->latest()
            ->paginate($this->perPage($request))
            ->withQueryString();

        $branches = Branch::orderBy('name')->get();

        $counts = [
            'total' => Subscriber::count(),
            'active' => Subscriber::query()
                ->whereHas('subscriptions', fn ($q) => $q->where('status', 'active')->where('expires_at', '>', now()))
                ->count(),
            'expired' => Subscriber::query()
                ->whereDoesntHave('subscriptions', fn ($q) => $q->where('status', 'active')->where('expires_at', '>', now()))
                ->count(),
        ];

        return view('subscribers.index', compact('subscribers', 'branches', 'counts'));
    }

    public function active(Request $request): View
    {
        $subscribers = Subscriber::query()
            ->whereHas('subscriptions', fn ($q) => $q->where('status', 'active')->where('expires_at', '>', now()))
            ->with(['branch', 'subscriptions'])
            ->latest()
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('subscribers.active', compact('subscribers'));
    }

    public function expired(Request $request): View
    {
        $subscribers = Subscriber::query()
            ->whereDoesntHave('subscriptions', fn ($q) => $q->where('status', 'active')->where('expires_at', '>', now()))
            ->with(['branch', 'subscriptions'])
            ->latest()
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('subscribers.expired', compact('subscribers'));
    }

    public function store(SubscriberRequest $request): RedirectResponse
    {
        $subscriber = Subscriber::create($request->validated() + [
            'created_by' => auth()->id(),
        ]);

        return redirect()
            ->route('subscribers.index')
            ->with('status', "Subscriber {$subscriber->name} created.");
    }

    public function update(SubscriberRequest $request, Subscriber $subscriber): RedirectResponse
    {
        $subscriber->update($request->validated());

        return redirect()
            ->route('subscribers.index')
            ->with('status', "Subscriber {$subscriber->name} updated.");
    }

    public function destroy(Subscriber $subscriber): RedirectResponse
    {
        $name = $subscriber->name;
        $subscriber->delete();

        return redirect()
            ->route('subscribers.index')
            ->with('status', "Subscriber {$name} deleted.");
    }

    public function block(Subscriber $subscriber): RedirectResponse
    {
        $hotspot = app(HotspotService::class);

        if (! $hotspot->block($subscriber)) {
            return back()->withErrors(['subscriber' => "Could not block {$subscriber->name} on their device."]);
        }

        $subscriber->update(['status' => 'blocked']);

        return back()->with('status', "Blocked {$subscriber->name} (device + live sessions).");
    }

    public function unblock(Subscriber $subscriber): RedirectResponse
    {
        $hotspot = app(HotspotService::class);

        if (! $hotspot->unblock($subscriber)) {
            return back()->withErrors(['subscriber' => "Could not unblock {$subscriber->name} on their device."]);
        }

        $subscriber->update(['status' => 'active']);

        return back()->with('status', "Unblocked {$subscriber->name}.");
    }

    public function kick(Subscriber $subscriber): RedirectResponse
    {
        $hotspot = app(HotspotService::class);

        if (! $hotspot->kick($subscriber)) {
            return back()->withErrors(['subscriber' => "Could not kick {$subscriber->name}'s live sessions."]);
        }

        return back()->with('status', "Kicked live sessions for {$subscriber->name}.");
    }

    private function query(Request $request)
    {
        return Subscriber::query()
            ->when($request->filled('search'), fn ($q) => $q
                ->where('name', 'like', "%{$request->string('search')}%")
                ->orWhere('phone', 'like', "%{$request->string('search')}%")
                ->orWhere('email', 'like', "%{$request->string('search')}%"))
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')));
    }
}
