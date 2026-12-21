<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Hourly safety net for MovieNight personal uploads: ends idle rooms (30+ min
// with nobody seen in them) and re-queues cleanup for rooms left behind.
Schedule::command('movienight:purge-stale-rooms')->hourly();
