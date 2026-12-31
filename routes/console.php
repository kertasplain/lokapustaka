<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function (): void {
    Cache::put('scheduler:last_heartbeat_at', now('Asia/Jakarta')->format('d M Y H:i:s'), now()->addMinutes(5));
})
    ->name('scheduler-heartbeat')
    ->everyMinute()
    ->timezone('Asia/Jakarta');

Schedule::command('inlislite:send-reminders --scheduled')
    ->everyMinute()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('inlislite:sync-library-data --scheduled')
    ->everyMinute()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('inlislite:send-circulation-notifications --scheduled')
    ->everyMinute()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('inlislite:send-daily-report --scheduled')
    ->everyMinute()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('events:notify-upcoming --scheduled')
    ->everyMinute()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('inlislite:notify-invalid-whatsapp --scheduled')
    ->everyMinute()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->runInBackground();
