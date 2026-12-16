<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Data-retention policy: purges identity documents/numbers after the configured period (no-op before that).
Schedule::command('yatra:purge-personal-data')->dailyAt('03:00');
