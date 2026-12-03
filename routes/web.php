<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\AutoRenewController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CaptivePortalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HotspotPortalController;
use App\Http\Controllers\NetworkMonitorController;
use App\Http\Controllers\NotificationController;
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
use App\Http\Controllers\VoucherPdfController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function (): void {
    Route::get('/auth/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/auth/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:30,1')->name('login.store');
    Route::get('/auth/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/auth/register', [RegisteredUserController::class, 'store'])->middleware('throttle:10,1')->name('register.store');
    Route::get('/auth/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/auth/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:10,1')->name('password.email');
    Route::get('/auth/reset-password', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/auth/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:10,1')->name('password.store');
});

Route::post('/billing/payments/callback/{payment}', PaymentCallbackController::class)
    ->middleware('throttle:60,1')
    ->name('billing.payments.callback');

// RouterOS/Universal Client captive-portal metafiles: point the hotspot
// login URL at these so connecting devices bounce straight to the payment
// portal (meta-refresh preserves the mac/ip/ssid query parameters).
Route::prefix('hotspot')->name('hotspot.')->group(function (): void {
    Route::get('login.html', [CaptivePortalController::class, 'login'])->name('login');
    Route::get('disabled.html', [CaptivePortalController::class, 'disabled'])->name('disabled');

    // Public endpoints used by the standalone login.html hosted on RouterOS.
    // CSRF-exempt in bootstrap/app.php, rate-limited here.
    Route::post('voucher', [HotspotPortalController::class, 'voucher'])
        ->middleware('throttle:10,1')
        ->name('voucher.submit');
    Route::post('subscribe', [HotspotPortalController::class, 'subscribe'])
        ->middleware('throttle:10,1')
        ->name('subscribe.submit');
});

Route::prefix('portal')->name('portal.')->group(function (): void {
    Route::get('/', [PortalController::class, 'index'])->name('index');
    Route::post('/voucher', [PortalController::class, 'voucher'])->middleware('throttle:10,1')->name('voucher');
    Route::post('/pay', [PortalController::class, 'pay'])->middleware('throttle:10,1')->name('pay');
    Route::get('/pending/{payment}', [PortalController::class, 'pending'])->name('pending');
    Route::get('/status/{payment}', [PortalController::class, 'status'])->middleware('throttle:60,1')->name('status');
    Route::get('/success', [PortalController::class, 'success'])->name('success');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/analytics/export', [DashboardController::class, 'export'])
        ->middleware('throttle:30,1')
        ->name('dashboard.analytics.export');
    Route::get('/dashboard/analytics/{range?}', [DashboardController::class, 'analytics'])
        ->where('range', '[0-9]+')
        ->middleware('throttle:120,1')
        ->name('dashboard.analytics');
    Route::get('/dashboard/live', [DashboardController::class, 'live'])
        ->middleware('throttle:60,1')
        ->name('dashboard.live');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    Route::prefix('notifications')->name('notifications.')->group(function (): void {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/read-all', [NotificationController::class, 'readAll'])->name('read-all');
        Route::post('/{notification}/read', [NotificationController::class, 'read'])->whereUuid('notification')->name('read');
        Route::delete('/{notification}', [NotificationController::class, 'destroy'])->whereUuid('notification')->name('destroy');
    });

    Route::prefix('subscribers')->name('subscribers.')->group(function (): void {
        Route::get('/', [SubscriberController::class, 'index'])->name('index');
        Route::get('/active', [SubscriberController::class, 'active'])->name('active');
        Route::get('/expired', [SubscriberController::class, 'expired'])->name('expired');
        Route::post('/', [SubscriberController::class, 'store'])->name('store');
        Route::put('/{subscriber}', [SubscriberController::class, 'update'])->name('update');
        Route::post('/{subscriber}/block', [SubscriberController::class, 'block'])->middleware('admin')->name('block');
        Route::post('/{subscriber}/unblock', [SubscriberController::class, 'unblock'])->middleware('admin')->name('unblock');
        Route::post('/{subscriber}/kick', [SubscriberController::class, 'kick'])->middleware('admin')->name('kick');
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
        Route::get('/mobile-money', [PaymentController::class, 'mobileMoney'])->name('mobile-money');
        Route::get('/auto-renew', [AutoRenewController::class, 'index'])->name('auto-renew');
        Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers');
        Route::post('/vouchers', [VoucherController::class, 'store'])->middleware('admin')->name('vouchers.store');
        Route::post('/vouchers/single', [VoucherController::class, 'storeSingle'])->middleware('admin')->name('vouchers.single');
        Route::get('/vouchers/export', [VoucherController::class, 'export'])->name('vouchers.export');
        Route::post('/vouchers/{voucher}/revoke', [VoucherController::class, 'revoke'])->middleware('admin')->name('vouchers.revoke');
        Route::post('/vouchers/{voucher}/restore', [VoucherController::class, 'restore'])->middleware('admin')->name('vouchers.restore');
        Route::get('/vouchers/{voucher}/pdf', [VoucherPdfController::class, 'voucher'])->middleware('admin')->name('vouchers.pdf');
        Route::get('/vouchers/batches/{batch}/pdf', [VoucherPdfController::class, 'batch'])->middleware('admin')->name('vouchers.batch.pdf');
        Route::get('/refunds', [RefundController::class, 'index'])->name('refunds');
        Route::post('/refunds', [RefundController::class, 'store'])->name('refunds.store');
        Route::post('/refunds/{refund}/approve', [RefundController::class, 'approve'])->middleware('admin')->name('refunds.approve');
        Route::post('/refunds/{refund}/reject', [RefundController::class, 'reject'])->middleware('admin')->name('refunds.reject');
        Route::get('/revenue', [RevenueController::class, 'index'])->name('revenue');
    });

    Route::prefix('network')->name('network.')->group(function (): void {
        Route::get('/devices', [RouterController::class, 'index'])->name('devices');
        Route::post('/devices', [RouterController::class, 'store'])->middleware('admin')->name('devices.store');
        Route::get('/devices/{router}', [RouterController::class, 'show'])->name('devices.show');
        Route::get('/devices/{router}/edit', [RouterController::class, 'edit'])->name('devices.edit');
        Route::put('/devices/{router}', [RouterController::class, 'update'])->middleware('admin')->name('devices.update');
        Route::post('/devices/{router}/sync', [RouterController::class, 'sync'])->name('devices.sync');
        Route::delete('/devices/{router}', [RouterController::class, 'destroy'])->middleware('admin')->name('devices.destroy');
        Route::get('/hotspot-servers', [NetworkMonitorController::class, 'hotspotActive'])->name('hotspot-servers');
        Route::get('/hotspot-profiles', [NetworkMonitorController::class, 'hotspotProfiles'])->name('hotspot-profiles');
        Route::get('/walled-garden', [NetworkMonitorController::class, 'walledGarden'])->name('walled-garden');
        Route::get('/login-page', [NetworkMonitorController::class, 'loginPage'])->name('login-page');
        Route::get('/interfaces', [NetworkMonitorController::class, 'interfaces'])->name('interfaces');
        Route::get('/dhcp', [NetworkMonitorController::class, 'dhcp'])->name('dhcp');
        Route::get('/firewall', [NetworkMonitorController::class, 'firewall'])->name('firewall');
        Route::get('/queues', [NetworkMonitorController::class, 'queues'])->name('queues');
        Route::get('/pppoe', [NetworkMonitorController::class, 'pppoe'])->name('pppoe');
    });

    Route::prefix('wireless')->name('wireless.')->group(function (): void {
        Route::get('/access-points', [NetworkMonitorController::class, 'accessPoints'])->name('access-points');
        Route::get('/ssid-management', [NetworkMonitorController::class, 'wirelessInterfaces'])->name('ssid-management');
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
        Route::get('/notifications', [NotificationController::class, 'preferences'])->name('notifications');
        Route::post('/notifications', [NotificationController::class, 'updatePreferences'])->name('notifications.update');
        Route::get('/general', [SettingController::class, 'general'])->name('general');
        Route::post('/general', [SettingController::class, 'store'])->defaults('group', 'general')->name('general.store');
        Route::get('/integrations', [SettingController::class, 'integrations'])->name('integrations');
        Route::get('/sms-gateway', [SettingController::class, 'sms'])->name('sms-gateway');
        Route::post('/sms-gateway', [SettingController::class, 'store'])->defaults('group', 'sms')->name('sms-gateway.store');
        Route::get('/email-notifications', [SettingController::class, 'email'])->name('email-notifications');
        Route::post('/email-notifications', [SettingController::class, 'store'])->defaults('group', 'email')->name('email-notifications.store');
        Route::get('/backup-restore', [SettingController::class, 'backup'])->name('backup-restore');
        Route::post('/backup-restore/run', [SettingController::class, 'backupRun'])->name('backup-restore.run');
        Route::post('/backup-restore/plan', [SettingController::class, 'backupPlan'])->name('backup-restore.plan');
        Route::get('/backup-restore/download/{file}', [SettingController::class, 'backupDownload'])
            ->where('file', '[A-Za-z0-9._-]+')->name('backup-restore.download');
        Route::delete('/backup-restore/{file}', [SettingController::class, 'backupDelete'])
            ->where('file', '[A-Za-z0-9._-]+')->name('backup-restore.destroy');
    });
});
