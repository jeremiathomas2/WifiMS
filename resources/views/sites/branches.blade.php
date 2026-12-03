@extends('layouts.app')

@section('title', 'Branches')
@section('breadcrumb', 'Branches')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Branches</div>
        <div class="page-subtitle">Manage branch rollout, managers, and router distribution.</div>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('addBranchModal')"><i class="fas fa-plus"></i> Add Branch</button>
    </div>
</div>

@if ($errors->has('branch'))
    <div class="auth-alert auth-alert-error" style="margin-bottom:16px;">{{ $errors->first('branch') }}</div>
@endif

<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue"><i class="fas fa-building"></i></div>
        <div class="stat-label">Branches</div>
        <div class="stat-value">{{ $stats['total'] }}</div>
        <div class="stat-change">Covered sites</div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon green"><i class="fas fa-users"></i></div>
        <div class="stat-label">Subscribers</div>
        <div class="stat-value">{{ number_format($stats['subscribers']) }}</div>
        <div class="stat-change">Across branches</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon purple"><i class="fas fa-ethernet"></i></div>
        <div class="stat-label">Routers</div>
        <div class="stat-value">{{ $stats['routers'] }}</div>
        <div class="stat-change">Deployed devices</div>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>Name</th><th>City</th><th>Manager</th><th>Phone</th><th>Subscribers</th><th>Routers</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
            <tbody>
                @forelse ($branches as $branch)
                    <tr>
                        <td>{{ $branch->name }}</td>
                        <td>{{ $branch->city ?? '—' }}</td>
                        <td>{{ $branch->manager_name ?? '—' }}</td>
                        <td>{{ $branch->phone ?? '—' }}</td>
                        <td>{{ number_format($branch->subscribers_count) }}</td>
                        <td>{{ $branch->routers_count }}</td>
                        <td><span class="badge {{ $branch->status === 'active' ? 'badge-green' : 'badge-gray' }}">{{ ucfirst($branch->status) }}</span></td>
                        <td>
                            <x-table-actions :label="'Actions for '.$branch->name">
                                <a class="btn btn-secondary btn-sm" href="{{ route('subscribers.index', ['branch_id' => $branch->id]) }}"><i class="fas fa-users"></i> View subscribers</a>
                                <form method="POST" action="{{ route('sites.branches.destroy', $branch) }}" data-confirm="Delete {{ $branch->name }}?" data-confirm-title="Delete branch" data-confirm-ok="Delete" data-confirm-danger>
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i> Delete branch</button>
                                </form>
                            </x-table-actions>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:24px;">No branches yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $branches->links() }}
</div>

<div class="modal-overlay" id="addBranchModal">
    <div class="modal">
        <form method="POST" action="{{ route('sites.branches.store') }}">
            @csrf
            <div class="modal-header"><div class="modal-title">Add Branch</div><button type="button" class="modal-close" onclick="closeModal('addBranchModal')"><i class="fas fa-times"></i></button></div>
            <div class="modal-body">
                <div class="mb-12"><label class="form-label">Name</label><input class="form-control" type="text" name="name" placeholder="e.g. Hostel C" required></div>
                <div class="mb-12"><label class="form-label">City</label><input class="form-control" type="text" name="city" placeholder="Mwanza"></div>
                <div class="mb-12"><label class="form-label">Address</label><input class="form-control" type="text" name="address"></div>
                <div class="mb-12"><label class="form-label">Manager</label><input class="form-control" type="text" name="manager_name"></div>
                <div class="mb-12"><label class="form-label">Phone</label><input class="form-control" type="text" name="phone"></div>
                <input type="hidden" name="status" value="active">
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" onclick="closeModal('addBranchModal')">Cancel</button><button type="submit" class="btn btn-primary">Create Branch</button></div>
        </form>
    </div>
</div>
@endsection
