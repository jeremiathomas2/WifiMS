<?php

namespace App\Providers;

use App\Services\Payments\FakePaymentGateway;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\SelcomPaymentGateway;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PaymentGateway::class, function (): PaymentGateway {
            $driver = (string) config('payment.gateway', 'fake');

            return match ($driver) {
                'selcom' => new SelcomPaymentGateway,
                'fake' => $this->app->environment('production')
                    ? throw new RuntimeException('The "fake" payment gateway is disabled in production. Set PAYMENT_GATEWAY=selcom.')
                    : new FakePaymentGateway,
                default => throw new RuntimeException("Unknown payment gateway [{$driver}]."),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.onlink');

        View::composer('partials.app.sidebar', function ($view): void {
            $view->with('sidebarSubscriberCount', \App\Models\Subscriber::query()->count());
        });
    }
}
