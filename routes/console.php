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
