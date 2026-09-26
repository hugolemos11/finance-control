<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Automatically update market prices hourly during weekdays and daily on weekends
Schedule::command('finance:sync-investment-prices')->hourly();

// Automatically sync bank accounts
Schedule::command('finance:sync-accounts')->everyThreeHours();
