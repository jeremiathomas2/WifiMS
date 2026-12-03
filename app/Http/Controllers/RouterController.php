<?php

namespace App\Http\Controllers;

use App\Http\Requests\RouterRequest;
use App\Models\Branch;
use App\Models\Router;
use App\Services\Network\NetworkDeviceService;
use App\Services\Notifications\InAppNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RouterController extends Controller
{
    public function __construct(private readonly NetworkDeviceService $devices)
    {
    }

    public function index(): View
    {
        $routers = Router::with(['branch', 'accessPoints'])->latest()->get();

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
        $validated = $request->validated();
        $validated['vendor'] ??= 'mikrotik';
        $validated['status'] = 'unknown';

        $router = Router::create($validated);

        try {
            $this->devices->sync($router);
        } catch (\Throwable $e) {
            return redirect()
                ->route('network.devices')
                ->withErrors(['router' => "Device added but could not be reached: {$e->getMessage()}"]);
        }

        return redirect()
            ->route('network.devices')
            ->with('status', "Device {$router->name} added.");
    }

    public function show(Router $router): View
    {
        $session = null;
        $error = null;

        try {
            $device = $this->devices->factory()->for($router);
            $session = [
                'info' => $device->systemInfo(),
                'aps' => $device->accessPoints(),
                'sessions' => $device->activeSessions(),
                'users' => $device->hotspotUsers(),
                'management' => $this->devices->factory()->supportsManagement($router),
            ];
        } catch (\Throwable $e) {
            $error = 'Could not reach device: '.$e->getMessage();
        }

        return view('network.router-show', compact('router', 'session', 'error'));
    }

    public function edit(Router $router): View
    {
        $branches = Branch::orderBy('name')->get();

        return view('network.router-edit', compact('router', 'branches'));
    }

    public function update(RouterRequest $request, Router $router): RedirectResponse
    {
        $validated = $request->validated();

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $router->update($validated);

        return redirect()
            ->route('network.devices.show', $router)
            ->with('status', "Device {$router->name} updated.");
    }

    public function destroy(Router $router): RedirectResponse
    {
        $name = $router->name;
        $router->delete();

        return redirect()
            ->route('network.devices')
            ->with('status', "Device {$name} removed.");
    }

    public function sync(Router $router): RedirectResponse
    {
        try {
            $this->devices->sync($router);

            return back()->with('status', "Device {$router->name} is online.");
        } catch (\Throwable $e) {
            app(InAppNotificationService::class)->notifyRoles(
                'network_alert',
                'Device unreachable',
                "{$router->name} could not be reached during a sync: {$e->getMessage()}",
                route('network.devices.show', $router),
                'error',
            );

            return back()->withErrors(['router' => "Could not reach {$router->name}: {$e->getMessage()}"]);
        }
    }
}