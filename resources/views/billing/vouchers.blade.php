@extends('layouts.app')

@section('title', 'Vouchers')
@section('breadcrumb', 'Vouchers')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Vouchers</div>
        <div class="page-subtitle">Manage voucher generation, redemption, and inventory readiness.</div>
    </div>
    <div class="page-actions">
        <a href="{{ route('billing.vouchers.export') }}" class="btn btn-secondary btn-sm"><i class="fas fa-download"></i> Export CSV</a>
        @auth
            @if (auth()->user()->isAdmin())
                <button type="button" class="btn btn-primary btn-sm" onclick="openModal('singleVoucherModal')"><i class="fas fa-ticket"></i> Generate Single Voucher</button>
            @endif
        @endauth
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success"><i class="fas fa-circle-check"></i> {{ session('status') }}</div>
@endif

@error('voucher')
    <div class="alert alert-error"><i class="fas fa-circle-exclamation"></i> {{ $message }}</div>
@enderror

<div class="stats-grid">
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-ticket"></i></div>
        <div class="stat-label">Unused</div>
        <div class="stat-value">{{ number_format($stats['unused']) }}</div>
        <div class="stat-change">Ready to sell</div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon blue"><i class="fas fa-circle-check"></i></div>
        <div class="stat-label">Used</div>
        <div class="stat-value">{{ number_format($stats['used']) }}</div>
        <div class="stat-change">Redeemed</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-icon yellow"><i class="fas fa-ban"></i></div>
        <div class="stat-label">Revoked</div>
        <div class="stat-value">{{ number_format($stats['revoked']) }}</div>
        <div class="stat-change">Invalidated</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon purple"><i class="fas fa-layer-group"></i></div>
        <div class="stat-label">Batches</div>
        <div class="stat-value">{{ $stats['batches'] }}</div>
        <div class="stat-change">Generated</div>
    </div>
</div>

@auth
    @if (auth()->user()->isAdmin())
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Generate Voucher Batch</div>
                    <div class="card-subtitle">Creates unique PINs redeemable against the selected package.</div>
                </div>
            </div>
            <form method="POST" action="{{ route('billing.vouchers.store') }}" class="grid-2">
                @csrf
                <div>
                    <label class="form-label">Batch Name</label>
                    <input class="form-control" type="text" name="name" placeholder="e.g. August Reseller Stock" required>
                </div>
                <div>
                    <label class="form-label">Quantity</label>
                    <input class="form-control" type="number" name="quantity" value="50" min="1" max="1000" required>
                </div>
                <div>
                    <label class="form-label">Package</label>
                    <select class="form-control" name="package_id" required>
                        <option value="">Select package</option>
                        @foreach ($packages as $package)
                            <option value="{{ $package->id }}">{{ $package->name }} — TZS {{ number_format($package->price) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-8" style="align-items:flex-end;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-ticket"></i> Generate Batch</button>
                </div>
            </form>
        </div>
    @endif
@endauth

<div class="card" style="padding:0;overflow:hidden;">
    <div class="card-header" style="padding:16px 20px 0;">
        <div>
            <div class="card-title">Batches</div>
            <div class="card-subtitle">Recent generation runs.</div>
        </div>
    </div>
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>Batch</th><th>Package</th><th>Generated</th><th>Used</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($batches as $batch)
                    <tr>
                        <td>{{ $batch->name }}</td>
                        <td>{{ $batch->package?->name ?? '—' }}</td>
                        <td>{{ $batch->created_at->format('M d, Y H:i') }}</td>
                        <td>{{ $batch->used_count }} / {{ $batch->quantity }}</td>
                        <td><span class="badge badge-green">{{ ucfirst($batch->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:24px;">No batches generated.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="card-header" style="padding:16px 20px 0;">
        <div>
            <div class="card-title">Voucher Inventory</div>
            <div class="card-subtitle">Search or filter the PIN inventory.</div>
        </div>
    </div>
    <form method="GET" action="{{ route('billing.vouchers') }}" style="padding:12px 20px 4px;">
        <div class="flex gap-8" style="flex-wrap:wrap;">
            <input class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="Search by PIN..." style="max-width:260px;">
            <select class="form-control" name="status" style="max-width:180px;">
                <option value="">All statuses</option>
                <option value="unused" @selected(request('status') === 'unused')>Unused</option>
                <option value="used" @selected(request('status') === 'used')>Used</option>
                <option value="revoked" @selected(request('status') === 'revoked')>Revoked</option>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-filter"></i> Filter</button>
            @if (request()->has('search') || request()->filled('status'))
                <a href="{{ route('billing.vouchers') }}" class="btn btn-secondary btn-sm"><i class="fas fa-xmark"></i> Clear</a>
            @endif
        </div>
    </form>
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>Pin</th><th>Amount</th><th>Package</th><th>Batch</th><th>Status</th><th>Used By</th><th class="text-right">Actions</th></tr></thead>
            <tbody>
                @forelse ($vouchers as $voucher)
                    <tr>
                        <td style="font-family:'JetBrains Mono',monospace;">{{ $voucher->pin }}</td>
                        <td>{{ \App\Support\Money::format($voucher->amount) }}</td>
                        <td>{{ $voucher->package?->name ?? '—' }}</td>
                        <td>{{ $voucher->batch?->name ?? '—' }}</td>
                        <td>
                            <span class="badge {{ $voucher->status === 'used' ? 'badge-green' : ($voucher->status === 'revoked' ? 'badge-red' : 'badge-blue') }}">
                                {{ ucfirst($voucher->status) }}
                            </span>
                        </td>
                        <td>
                            @if ($voucher->status === 'used' && $voucher->usedBy)
                                <span class="text-muted">{{ $voucher->usedBy->name }}</span>
                                <div class="text-muted" style="font-size:11px;">{{ optional($voucher->used_at)->format('M d, H:i') }}</div>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            <x-table-actions :label="'Actions for voucher '.$voucher->pin">
                                <button type="button" class="btn btn-secondary btn-sm" onclick="copyPin(this, '{{ $voucher->pin }}')"><i class="fas fa-copy"></i> Copy PIN</button>
                                @if (auth()->user()->isAdmin() && $voucher->status === 'unused')
                                    <form method="POST" action="{{ route('billing.vouchers.revoke', $voucher) }}" data-confirm="Revoke voucher {{ $voucher->pin }}?" data-confirm-title="Revoke voucher" data-confirm-ok="Revoke" data-confirm-danger>
                                        @csrf
                                        <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-ban"></i> Revoke voucher</button>
                                    </form>
                                @endif
                                @if (auth()->user()->isAdmin() && $voucher->status === 'revoked')
                                    <form method="POST" action="{{ route('billing.vouchers.restore', $voucher) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-rotate-left"></i> Restore to unused</button>
                                    </form>
                                @endif
                            </x-table-actions>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:24px;">No vouchers match your filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $vouchers->links() }}
</div>

@auth
    @if (auth()->user()->isAdmin())
        <div class="modal-overlay" id="singleVoucherModal">
            <div class="modal">
                <form method="POST" action="{{ route('billing.vouchers.single') }}">
                    @csrf
                    <div class="modal-header"><div class="modal-title">Generate Single Voucher</div><button type="button" class="modal-close" onclick="closeModal('singleVoucherModal')"><i class="fas fa-times"></i></button></div>
                    <div class="modal-body">
                        <div class="mb-12"><label class="form-label">Package</label>
                            <select class="form-control" name="package_id" required>
                                <option value="">Select package</option>
                                @foreach ($packages as $package)
                                    <option value="{{ $package->id }}">{{ $package->name }} — TZS {{ number_format($package->price) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-12"><label class="form-label">Notes (optional)</label><input class="form-control" type="text" name="notes" placeholder="e.g. Walk-in sale at head office"></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary" onclick="closeModal('singleVoucherModal')">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-ticket"></i> Generate Voucher</button></div>
                </form>
            </div>
        </div>
    @endif
@endauth
@endsection
