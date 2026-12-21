<?php
use Illuminate\Support\Facades\Schedule;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
Schedule::call(function () {
    \Illuminate\Support\Facades\Log::info('Scheduler heartbeat at '.now());
})->everyFiveMinutes();

// Milestone 3: daily sweep for documents that are expiring or expired.
// The server cron runs schedule:run every five minutes, so this fires
// once a day at the time below.
Schedule::command('documents:check-expiries')
    ->dailyAt(config('portal.alerts.run_at', '06:40'))
    ->withoutOverlapping();
