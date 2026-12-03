<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AutoRenewController extends Controller
{
    public function index(Request $request): View
    {
        $subscriptions = Subscription::query()
            ->where('auto_renew', true)
            ->with(['subscriber', 'package', 'payments'])
            ->orderBy('expires_at')
            ->paginate($this->perPage($request))
            ->withQueryString();

        $stats = [
            'enabled' => config('payment.billing.auto_renew.enabled', true),
            'window_hours' => config('payment.billing.auto_renew.window_hours', 24),
            'max_attempts' => config('payment.billing.auto_renew.max_attempts', 3),
            'grace_hours' => config('payment.billing.auto_renew.grace_hours', 24),
        ];

        return view('billing.auto-renew', compact('subscriptions', 'stats'));
    }
}
