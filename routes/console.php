<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Schedule::command('saymha:backup')->dailyAt('02:00')->onOneServer();
\Illuminate\Support\Facades\Schedule::command('saymha:membership-reminders')->dailyAt('07:00')->onOneServer();
\Illuminate\Support\Facades\Schedule::command('saymha:payments-sweep')->everyThirtyMinutes()->onOneServer();
