<?php

use App\Services\SettingsStore;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

$runTime = '08:00';
$timezone = 'Asia/Karachi';

try {
    if (Schema::hasTable('settings')) {
        $settings = app(SettingsStore::class);
        $candidate = (string) $settings->get('run_time', '08:00');
        if (preg_match('/^\d{2}:\d{2}$/', $candidate) === 1) {
            $runTime = $candidate;
        }
        $zone = (string) $settings->get('timezone', 'Asia/Karachi');
        if ($zone !== '') {
            $timezone = $zone;
        }
    }
} catch (Throwable) {
    // The scheduler still has a default when the database is not ready.
}

Schedule::command('jobpilot:run --once')
    ->dailyAt($runTime)
    ->timezone($timezone)
    ->withoutOverlapping(10);

Schedule::command('jobpilot:run --resume --once')
    ->everyMinute()
    ->withoutOverlapping(10);

Schedule::command('queue:work database --stop-when-empty --max-jobs=5 --max-time=50 --tries=2')
    ->everyMinute()
    ->withoutOverlapping(10)
    ->runInBackground();

Schedule::command('jobpilot:expire-approvals')->hourly();
Schedule::command('jobpilot:digest')->dailyAt('18:00')->timezone($timezone);
