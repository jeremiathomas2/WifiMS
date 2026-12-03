<?php

namespace App\Http\Controllers;

use App\Http\Requests\VoucherBatchRequest;
use App\Models\Package;
use App\Models\Voucher;
use App\Models\VoucherBatch;
use App\Services\Vouchers\VoucherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function __construct(private readonly VoucherService $vouchers)
    {
    }

    public function index(Request $request): View
    {
        $batches = VoucherBatch::with(['package'])
            ->withCount('vouchers')
            ->latest()
            ->get()
            ->map(function (VoucherBatch $batch) {
                $batch->used_count = $batch->vouchers()->where('status', 'used')->count();

                return $batch;
            });

        $vouchers = Voucher::with(['batch', 'package', 'usedBy'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('search'), fn ($q) => $q->where('pin', 'like', "%{$request->string('search')}%"))
            ->latest()
            ->paginate($this->perPage($request, 30))
            ->withQueryString();

        $packages = Package::where('is_active', true)->get();

        $stats = [
            'unused' => Voucher::where('status', 'unused')->count(),
            'used' => Voucher::where('status', 'used')->count(),
            'revoked' => Voucher::where('status', 'revoked')->count(),
            'batches' => VoucherBatch::count(),
        ];

        return view('billing.vouchers', compact('batches', 'vouchers', 'packages', 'stats'));
    }

    public function store(VoucherBatchRequest $request): RedirectResponse
    {
        $package = Package::findOrFail($request->integer('package_id'));

        $this->vouchers->generateBatch(
            $request->string('name')->toString(),
            $request->integer('quantity'),
            $package,
            $request->string('notes')->toString(),
        );

        return redirect()
            ->route('billing.vouchers')
            ->with('status', 'Voucher batch generated.');
    }

    public function storeSingle(Request $request): RedirectResponse
    {
        $request->validate([
            'package_id' => ['required', 'exists:packages,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $package = Package::findOrFail($request->integer('package_id'));

        $voucher = $this->vouchers->generateSingle(
            $package,
            $request->string('notes')->toString(),
        );

        return redirect()
            ->route('billing.vouchers')
            ->with('status', "Voucher {$voucher->pin} generated.");
    }

    public function revoke(Voucher $voucher): RedirectResponse
    {
        $voucher->update(['status' => 'revoked']);

        return redirect()
            ->route('billing.vouchers')
            ->with('status', "Voucher {$voucher->pin} revoked.");
    }

    public function restore(Voucher $voucher): RedirectResponse
    {
        if ($voucher->status !== 'revoked') {
            return redirect()
                ->route('billing.vouchers')
                ->withErrors(['voucher' => "Voucher {$voucher->pin} cannot be restored in its current state."]);
        }

        $voucher->update(['status' => 'unused']);

        return redirect()
            ->route('billing.vouchers')
            ->with('status', "Voucher {$voucher->pin} restored to unused.");
    }

    public function export(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Pin', 'Amount', 'Package', 'Batch', 'Status', 'Used At']);

            Voucher::with(['package', 'batch'])
                ->chunk(500, function ($vouchers) use ($handle) {
                    foreach ($vouchers as $voucher) {
                        fputcsv($handle, [
                            $voucher->pin,
                            $voucher->amount,
                            $voucher->package?->name,
                            $voucher->batch?->name,
                            $voucher->status,
                            $voucher->used_at?->toDateTimeString(),
                        ]);
                    }
                });

            fclose($handle);
        }, 'vouchers-'.now()->format('Ymd-His').'.csv');
    }
}
