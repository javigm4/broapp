<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('flashes:prune')->hourly();
Schedule::command('challenges:generate-weekly')->weeklyOn(1, '08:00');
Schedule::command('challenges:generate-daily')->dailyAt('09:00');
Schedule::command('engagement:send-reminders')->dailyAt('20:00');
Schedule::command('checkers:sweep-timeouts')->everyMinute();
Schedule::command('blackjack:sweep-timeouts')->everyMinute();
Schedule::command('karma:reset-monthly')->monthlyOn(1, '00:05');
