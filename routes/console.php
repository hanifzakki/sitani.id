<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('sitani:run-schedules')->everyMinute()->withoutOverlapping();
Schedule::command('sitani:sync-plts')->everyTwoMinutes()->withoutOverlapping();
