<?php

namespace App\Http\Controllers;

use App\Http\Requests\PackageRequest;
use App\Models\Package;
use App\Models\Subscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(): View
    {
        $packages = Package::withCount('subscriptions')
            ->orderBy('is_featured', 'desc')
            ->orderBy('price')
            ->get();

        return view('subscriptions.packages', compact('packages'));
    }

    public function store(PackageRequest $request): RedirectResponse
    {
        Package::create($request->validated() + ['is_active' => true]);

        return redirect()
            ->route('subscriptions.packages')
            ->with('status', 'Package created and visible on the customer portal.');
    }

    public function update(PackageRequest $request, Package $package): RedirectResponse
    {
        $package->update($request->validated());

        return redirect()
            ->route('subscriptions.packages')
            ->with('status', "Package {$package->name} updated.");
    }

    public function toggle(Package $package): RedirectResponse
    {
        $package->update(['is_active' => ! $package->is_active]);

        return redirect()
            ->route('subscriptions.packages')
            ->with('status', "Package {$package->name} is now ".($package->is_active ? 'visible' : 'hidden').' on the customer portal.');
    }

    public function destroy(Package $package): RedirectResponse
    {
        if (Subscription::query()->where('package_id', $package->id)->exists()) {
            return redirect()
                ->route('subscriptions.packages')
                ->withErrors(['package' => 'Cannot delete a package that has subscriptions.']);
        }

        $package->delete();

        return redirect()
            ->route('subscriptions.packages')
            ->with('status', "Package {$package->name} deleted.");
    }
}
