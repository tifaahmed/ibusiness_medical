<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule membership expiration check to run daily after 12:00
Schedule::command('memberships:deactivate-expired')
    ->dailyAt('12:00')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();

// An import the operator walked away from leaves its unpacked package on disk,
// which for a package with images is not small. Sweep the stale ones nightly.
Schedule::call(function () {
    app(\App\Services\FacilityMigration\FacilityMigrationImporter::class)->pruneStaleSessions(24);
})->dailyAt('03:30')->name('facility-migration-session-prune')->withoutOverlapping();

// The app's home strips are saved in the cache and rebuilt once a day (the home page only reads the saved copy).
Schedule::command('home:shelves-refresh')
    ->dailyAt('03:00')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();

// Loyalty points older than the admin-set months (default 6) expire on the 1st of each month — only while the admin switch is on.
Schedule::command('loyalty:expire-points')
    ->monthlyOn(1, '04:00')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();

// Scheduled push notifications (/admin/push): once on a date, weekly or monthly. Needs the server cron `schedule:run`.
Schedule::command('push:send-scheduled')
    ->everyMinute()
    ->withoutOverlapping(30);

// Log retention (90 days of visits, 30 days of crash reports, old phones masked). Off unless PRIVACY_PRUNE_LOGS=true.
if (config('privacy.prune_logs')) {
    Schedule::command('privacy:prune-logs --apply')->dailyAt('02:30')->timezone(config('app.timezone'))->withoutOverlapping();
}

// The hash of an erased account's phone is kept for ERASED_PHONE_MONTHS only.
Schedule::call(fn () => \App\Models\ErasedPhone::prune())->name('erased-phones-prune')->dailyAt('02:40');
