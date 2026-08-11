<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NetworkMonitorController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RevenueController;
use App\Http\Controllers\RouterController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SubscriberController;
use App\Http\Controllers\SubscriptionOverviewController;
use App\Http\Controllers\VoucherController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function (): void {
    Route::get('/auth/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/auth/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('/auth/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/auth/register', [RegisteredUserController::class, 'store'])->name('register.store');
    Route::get('/auth/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/auth/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('/auth/reset-password', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/auth/reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::post('/billing/payments/callback/{payment}', PaymentCallbackController::class)->name('billing.payments.callback');

Route::prefix('portal')->name('portal.')->group(function (): void {
    Route::get('/', [PortalController::class, 'index'])->name('index');
    Route::post('/voucher', [PortalController::class, 'voucher'])->name('voucher');
    Route::post('/pay', [PortalController::class, 'pay'])->name('pay');
    Route::get('/pending/{payment}', [PortalController::class, 'pending'])->name('pending');
    Route::get('/status/{payment}', [PortalController::class, 'status'])->name('status');
    Route::get('/success', [PortalController::class, 'success'])->name('success');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    Route::prefix('subscribers')->name('subscribers.')->group(function (): void {
        Route::get('/', [SubscriberController::class, 'index'])->name('index');
        Route::get('/active', [SubscriberController::class, 'active'])->name('active');
        Route::get('/expired', [SubscriberController::class, 'expired'])->name('expired');
        Route::post('/', [SubscriberController::class, 'store'])->name('store');
        Route::put('/{subscriber}', [SubscriberController::class, 'update'])->name('update');
        Route::delete('/{subscriber}', [SubscriberController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('subscriptions')->name('subscriptions.')->group(function (): void {
        Route::get('/', [SubscriptionOverviewController::class, 'index'])->name('index');
        Route::post('/{subscription}/extend', [SubscriptionOverviewController::class, 'extend'])->middleware('admin')->name('extend');
        Route::post('/{subscription}/cancel', [SubscriptionOverviewController::class, 'cancel'])->middleware('admin')->name('cancel');
        Route::delete('/{subscription}', [SubscriptionOverviewController::class, 'destroy'])->middleware('admin')->name('destroy');
        Route::get('/packages', [PackageController::class, 'index'])->name('packages');
        Route::post('/packages', [PackageController::class, 'store'])->name('packages.store');
        Route::put('/packages/{package}', [PackageController::class, 'update'])->name('packages.update');
        Route::post('/packages/{package}/toggle', [PackageController::class, 'toggle'])->name('packages.toggle');
        Route::delete('/packages/{package}', [PackageController::class, 'destroy'])->name('packages.destroy');
    });

    Route::prefix('billing')->name('billing.')->group(function (): void {
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments');
        Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
        Route::get('/mobile-money', fn () => view('billing.mobile-money'))->name('mobile-money');
        Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers');
        Route::post('/vouchers', [VoucherController::class, 'store'])->middleware('admin')->name('vouchers.store');
        Route::post('/vouchers/single', [VoucherController::class, 'storeSingle'])->middleware('admin')->name('vouchers.single');
        Route::get('/vouchers/export', [VoucherController::class, 'export'])->name('vouchers.export');
        Route::post('/vouchers/{voucher}/revoke', [VoucherController::class, 'revoke'])->middleware('admin')->name('vouchers.revoke');
        Route::post('/vouchers/{voucher}/restore', [VoucherController::class, 'restore'])->middleware('admin')->name('vouchers.restore');
        Route::get('/refunds', [RefundController::class, 'index'])->name('refunds');
        Route::post('/refunds', [RefundController::class, 'store'])->name('refunds.store');
        Route::post('/refunds/{refund}/approve', [RefundController::class, 'approve'])->middleware('admin')->name('refunds.approve');
        Route::post('/refunds/{refund}/reject', [RefundController::class, 'reject'])->middleware('admin')->name('refunds.reject');
        Route::get('/revenue', [RevenueController::class, 'index'])->name('revenue');
    });

    Route::prefix('network')->name('network.')->group(function (): void {
        Route::get('/devices', [RouterController::class, 'index'])->name('devices');
        Route::post('/devices', [RouterController::class, 'store'])->middleware('admin')->name('devices.store');
        Route::post('/devices/{router}/sync', [RouterController::class, 'sync'])->name('devices.sync');
        Route::delete('/devices/{router}', [RouterController::class, 'destroy'])->middleware('admin')->name('devices.destroy');
        Route::get('/hotspot-servers', [NetworkMonitorController::class, 'hotspotActive'])->name('hotspot-servers');
        Route::get('/hotspot-profiles', [NetworkMonitorController::class, 'hotspotProfiles'])->name('hotspot-profiles');
        Route::view('/walled-garden', 'network.walled-garden')->name('walled-garden');
        Route::view('/login-page', 'network.login-page')->name('login-page');
        Route::get('/interfaces', [NetworkMonitorController::class, 'interfaces'])->name('interfaces');
        Route::get('/dhcp', [NetworkMonitorController::class, 'dhcp'])->name('dhcp');
        Route::view('/firewall', 'network.firewall')->name('firewall');
        Route::view('/queues', 'network.queues')->name('queues');
        Route::view('/pppoe', 'network.pppoe')->name('pppoe');
    });

    Route::prefix('wireless')->name('wireless.')->group(function (): void {
        Route::view('/access-points', 'wireless.access-points')->name('access-points');
        Route::view('/ssid-management', 'wireless.ssid-management')->name('ssid-management');
        Route::get('/signal-monitor', [NetworkMonitorController::class, 'signalMonitor'])->name('signal-monitor');
    });

    Route::prefix('sites')->name('sites.')->group(function (): void {
        Route::get('/branches', [BranchController::class, 'index'])->name('branches');
        Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
        Route::put('/branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
        Route::delete('/branches/{branch}', [BranchController::class, 'destroy'])->name('branches.destroy');
    });

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/revenue.csv', [ReportController::class, 'revenueCsv'])->name('reports.revenue.csv');
    Route::get('/reports/subscriptions.csv', [ReportController::class, 'subscriptionsCsv'])->name('reports.subscriptions.csv');

    Route::prefix('settings')->name('settings.')->group(function (): void {
        Route::get('/password', [ChangePasswordController::class, 'create'])->name('password');
        Route::post('/password', [ChangePasswordController::class, 'store'])->name('password.store');
        Route::get('/general', [SettingController::class, 'general'])->name('general');
        Route::post('/general', [SettingController::class, 'store'])->defaults('group', 'general')->name('general.store');
        Route::get('/integrations', [SettingController::class, 'integrations'])->name('integrations');
        Route::get('/sms-gateway', [SettingController::class, 'sms'])->name('sms-gateway');
        Route::post('/sms-gateway', [SettingController::class, 'store'])->defaults('group', 'sms')->name('sms-gateway.store');
        Route::get('/email-notifications', [SettingController::class, 'email'])->name('email-notifications');
        Route::post('/email-notifications', [SettingController::class, 'store'])->defaults('group', 'email')->name('email-notifications.store');
        Route::get('/backup-restore', [SettingController::class, 'backup'])->name('backup-restore');
        Route::post('/backup-restore', [SettingController::class, 'backupRun'])->name('backup-restore.run');
    });
});
