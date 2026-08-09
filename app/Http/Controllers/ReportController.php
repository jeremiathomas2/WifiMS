<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(): View
    {
        return view('reports.index');
    }

    public function revenueCsv(Request $request): StreamedResponse
    {
        $from = $request->filled('from') ? $request->date('from')->startOfDay() : now()->startOfMonth();
        $to = $request->filled('to') ? $request->date('to')->endOfDay() : now()->endOfDay();

        return response()->streamDownload(function () use ($from, $to): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Reference', 'Subscriber', 'Phone', 'Method', 'Amount', 'Status', 'Paid At']);

            Payment::with(['subscriber', 'method'])
                ->whereBetween('created_at', [$from, $to])
                ->chunk(500, function ($payments) use ($handle) {
                    foreach ($payments as $payment) {
                        fputcsv($handle, [
                            $payment->reference,
                            $payment->subscriber?->name,
                            $payment->subscriber?->phone,
                            $payment->method_name,
                            $payment->amount,
                            $payment->status,
                            $payment->paid_at?->toDateTimeString(),
                        ]);
                    }
                });

            fclose($handle);
        }, "revenue-{$from->format('Ymd')}-{$to->format('Ymd')}.csv");
    }

    public function subscriptionsCsv(Request $request): StreamedResponse
    {
        $from = $request->filled('from') ? $request->date('from')->startOfDay() : now()->startOfMonth();
        $to = $request->filled('to') ? $request->date('to')->endOfDay() : now()->endOfDay();

        return response()->streamDownload(function () use ($from, $to): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Subscriber', 'Phone', 'Package', 'Amount', 'Starts', 'Expires', 'Status']);

            Subscription::with(['subscriber', 'package'])
                ->whereBetween('starts_at', [$from, $to])
                ->chunk(500, function ($subscriptions) use ($handle) {
                    foreach ($subscriptions as $subscription) {
                        fputcsv($handle, [
                            $subscription->subscriber?->name,
                            $subscription->subscriber?->phone,
                            $subscription->package?->name,
                            $subscription->amount,
                            $subscription->starts_at?->toDateTimeString(),
                            $subscription->expires_at?->toDateTimeString(),
                            $subscription->status,
                        ]);
                    }
                });

            fclose($handle);
        }, "subscriptions-{$from->format('Ymd')}-{$to->format('Ymd')}.csv");
    }
}
