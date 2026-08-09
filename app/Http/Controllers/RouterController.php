<?php

namespace App\Http\Controllers;

use App\Http\Requests\RouterRequest;
use App\Models\Branch;
use App\Models\Router;
use App\Services\Mikrotik\MikrotikClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class RouterController extends Controller
{
    public function __construct(private readonly MikrotikClient $mikrotik)
    {
    }

    public function index(): View
    {
        $routers = Router::with('branch')->latest()->get();

        $stats = [
            'total' => $routers->count(),
            'online' => $routers->where('status', 'online')->count(),
            'offline' => $routers->where('status', 'offline')->count(),
            'unknown' => $routers->where('status', 'unknown')->count(),
        ];

        $branches = Branch::orderBy('name')->get();

        return view('network.devices', compact('routers', 'stats', 'branches'));
    }

    public function store(RouterRequest $request): RedirectResponse
    {
        $router = Router::create($request->validated() + ['status' => 'unknown']);

        $this->sync($router);

        return redirect()
            ->route('network.devices')
            ->with('status', "Router {$router->name} added.");
    }

    public function destroy(Router $router): RedirectResponse
    {
        $name = $router->name;
        $router->delete();

        return redirect()
            ->route('network.devices')
            ->with('status', "Router {$name} removed.");
    }

    public function sync(Router $router): RedirectResponse
    {
        try {
            $state = $this->mikrotik->resource($router)->systemResource();

            $router->update([
                'status' => 'online',
                'version' => $state['version'] ?? $router->version,
                'cpu_usage' => $state['cpu_load'] ?? null,
                'memory_usage' => $state['free_memory'] !== null
                    ? round(100 - (($state['free_memory'] / max($state['total_memory'], 1)) * 100), 2)
                    : null,
                'uptime' => $state['uptime'] ?? null,
                'last_synced_at' => now(),
            ]);

            return back()->with('status', "Router {$router->name} is online.");
        } catch (\Throwable $e) {
            Log::warning('Router sync failed', ['router' => $router->name, 'error' => $e->getMessage()]);

            $router->update(['status' => 'offline']);

            return back()->withErrors(['router' => "Could not reach {$router->name}: {$e->getMessage()}"]);
        }
    }
}
