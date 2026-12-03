<?php

namespace App\Http\Controllers;

use App\Http\Requests\BranchRequest;
use App\Models\Branch;
use App\Models\Router;
use App\Models\Subscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(Request $request): View
    {
        $branches = Branch::withCount(['subscribers', 'routers'])
            ->latest()
            ->paginate($this->perPage($request))
            ->withQueryString();

        $stats = [
            'total' => Branch::count(),
            'subscribers' => Subscriber::count(),
            'routers' => Router::count(),
        ];

        return view('sites.branches', compact('branches', 'stats'));
    }

    public function store(BranchRequest $request): RedirectResponse
    {
        Branch::create($request->validated());

        return redirect()
            ->route('sites.branches')
            ->with('status', 'Branch created.');
    }

    public function update(BranchRequest $request, Branch $branch): RedirectResponse
    {
        $branch->update($request->validated());

        return redirect()
            ->route('sites.branches')
            ->with('status', "Branch {$branch->name} updated.");
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        if ($branch->subscribers()->exists() || $branch->routers()->exists()) {
            return back()->withErrors(['branch' => 'Cannot delete a branch with subscribers or routers.']);
        }

        $branch->delete();

        return redirect()
            ->route('sites.branches')
            ->with('status', 'Branch deleted.');
    }
}
