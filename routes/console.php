<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('subscriber:expire')->everyMinute()->withoutOverlapping();
Schedule::command('subscriber:remind')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('backup:database')->dailyAt('02:30')->withoutOverlapping();
Schedule::command('network:sync')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('payments:reconcile')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('reconcile:sessions')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('billing:auto-renew')->hourly()->withoutOverlapping();
Schedule::command('usage:snapshot')->everyFifteenMinutes()->withoutOverlapping();
