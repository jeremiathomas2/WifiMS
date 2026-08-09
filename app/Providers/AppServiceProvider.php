<?php

namespace App\Providers;

use App\Services\Payments\FakePaymentGateway;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\SelcomPaymentGateway;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PaymentGateway::class, function (): PaymentGateway {
            return match (config('payment.gateway', 'fake')) {
                'selcom' => new SelcomPaymentGateway,
                default => new FakePaymentGateway,
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('partials.app.sidebar', function ($view): void {
            $view->with('sidebarSubscriberCount', \App\Models\Subscriber::query()->count());
        });
    }
}
