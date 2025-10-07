<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
// Schedule::command('ga4:sync')->everyMinute()->appendOutputTo(storage_path('logs/ga4-sync.log'));

Schedule::command('ga4:sync')->everyTenMinutes();
