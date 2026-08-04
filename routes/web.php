<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function (): void {
    Route::get('/auth/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/auth/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::view('/auth/register', 'auth.register')->name('register');
    Route::view('/auth/forgot-password', 'auth.forgot-password')->name('password.request');
});

Route::view('/auth/reset-password', 'auth.reset-password')->name('password.reset');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::view('/dashboard', 'dashboard.index')->name('dashboard');
    Route::view('/analytics', 'analytics.index')->name('analytics.index');

    Route::prefix('subscribers')->name('subscribers.')->group(function (): void {
        Route::view('/', 'subscribers.index')->name('index');
        Route::view('/active', 'subscribers.active')->name('active');
        Route::view('/expired', 'subscribers.expired')->name('expired');
    });

    Route::prefix('subscriptions')->name('subscriptions.')->group(function (): void {
        Route::view('/', 'subscriptions.index')->name('index');
        Route::view('/packages', 'subscriptions.packages')->name('packages');
    });

    Route::prefix('billing')->name('billing.')->group(function (): void {
        Route::view('/payments', 'billing.payments')->name('payments');
        Route::view('/mobile-money', 'billing.mobile-money')->name('mobile-money');
        Route::view('/vouchers', 'billing.vouchers')->name('vouchers');
        Route::view('/refunds', 'billing.refunds')->name('refunds');
        Route::view('/revenue', 'billing.revenue')->name('revenue');
    });

    Route::prefix('network')->name('network.')->group(function (): void {
        Route::view('/devices', 'network.devices')->name('devices');
        Route::view('/hotspot-servers', 'network.hotspot-servers')->name('hotspot-servers');
        Route::view('/hotspot-profiles', 'network.hotspot-profiles')->name('hotspot-profiles');
        Route::view('/walled-garden', 'network.walled-garden')->name('walled-garden');
        Route::view('/login-page', 'network.login-page')->name('login-page');
        Route::view('/interfaces', 'network.interfaces')->name('interfaces');
        Route::view('/dhcp', 'network.dhcp')->name('dhcp');
        Route::view('/firewall', 'network.firewall')->name('firewall');
        Route::view('/queues', 'network.queues')->name('queues');
        Route::view('/pppoe', 'network.pppoe')->name('pppoe');
    });

    Route::prefix('wireless')->name('wireless.')->group(function (): void {
        Route::view('/access-points', 'wireless.access-points')->name('access-points');
        Route::view('/ssid-management', 'wireless.ssid-management')->name('ssid-management');
        Route::view('/signal-monitor', 'wireless.signal-monitor')->name('signal-monitor');
    });

    Route::prefix('sites')->name('sites.')->group(function (): void {
        Route::view('/branches', 'sites.branches')->name('branches');
    });

    Route::view('/reports', 'reports.index')->name('reports.index');

    Route::prefix('settings')->name('settings.')->group(function (): void {
        Route::view('/general', 'settings.general')->name('general');
        Route::view('/integrations', 'settings.integrations')->name('integrations');
        Route::view('/sms-gateway', 'settings.sms-gateway')->name('sms-gateway');
        Route::view('/email-notifications', 'settings.email-notifications')->name('email-notifications');
        Route::view('/backup-restore', 'settings.backup-restore')->name('backup-restore');
    });
});
