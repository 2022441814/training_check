<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Training Check - Link Health Monitoring
|--------------------------------------------------------------------------
|
| Automatically queue external link health checks every hour.
|
*/

Schedule::command('links:check')
    ->hourly()
    ->withoutOverlapping();

/*
| Archive any evidence link that does not have a snapshot yet, and
| re-verify stored artefacts once a day.
*/
Schedule::command('links:archive --missing')
    ->dailyAt('02:30')
    ->withoutOverlapping();

Schedule::command('vault:verify')
    ->dailyAt('03:00')
    ->withoutOverlapping();
