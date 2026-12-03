@extends('layouts.app')

@section('title', 'Expired Subscribers')
@section('breadcrumb', 'Expired Subscribers')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Expired Subscribers</div>
        <div class="page-subtitle">Review renewals, churn risk, and reactivation queue.</div>
    </div>
    <div class="page-actions">
        <a href="{{ route('billing.payments') }}" class="btn btn-primary btn-sm"><i class="fas fa-money-bill-wave"></i> Record Payment</a>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-wrapper" style="border:none;">
        <table>
            <thead><tr><th>User</th><th>Phone</th><th>Branch</th><th>Last Plan</th><th>Expired</th><th>Action</th></tr></thead>
            <tbody>
                @forelse ($subscribers as $subscriber)
                    @php
                        $subscription = $subscriber->subscriptions()->latest('expires_at')->first();
                    @endphp
                    <tr>
                        <td>{{ $subscriber->name }}</td>
                        <td>{{ $subscriber->phone }}</td>
                        <td>{{ $subscriber->branch?->name ?? '—' }}</td>
                        <td>{{ $subscription?->package?->name ?? '—' }}</td>
                        <td>{{ $subscription?->expires_at?->format('M d H:i') ?? '—' }}</td>
                        <td>
                            <x-table-actions :label="'Actions for '.$subscriber->name">
                                <a class="btn btn-primary btn-sm" href="{{ route('billing.payments') }}"><i class="fas fa-rotate-right"></i> Renew subscription</a>
                                <a class="btn btn-secondary btn-sm" href="{{ route('subscribers.index', ['search' => $subscriber->phone]) }}"><i class="fas fa-user"></i> View subscriber</a>
                            </x-table-actions>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">No expired subscribers.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $subscribers->links() }}
</div>
@endsection
