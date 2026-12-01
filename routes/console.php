<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('tracker:stamp-missing-catalog-ids')
    ->dailyAt('01:20')
    ->timezone(config('tracker.visitor_timezone', 'Europe/London'));

if (config('accounting.depreciation_schedule.enabled', true)) {
    Schedule::command('accounting:post-depreciation --previous')
        ->monthlyOn(1, '02:00')
        ->timezone(config('accounting.depreciation_schedule.timezone', 'Europe/London'))
        ->withoutOverlapping()
        ->appendOutputTo(storage_path('logs/depreciation-post.log'));
}

