<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
        ]);

        // Provider webhooks cannot carry a Laravel CSRF token; integrity is
        // guaranteed by the gateway's own HMAC signature check instead
        // (SelcomPaymentGateway::verifyWebhook).
        $middleware->validateCsrfTokens(except: [
            'billing/payments/callback/*',
            // Public, unauthenticated captive-portal actions. The page is
            // served by RouterOS and cannot carry a Laravel session token;
            // these routes are rate-limited instead.
            'hotspot/voucher',
            'hotspot/subscribe',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->expectsJson() || $request->is('api/*'),
        );
    })->create();
