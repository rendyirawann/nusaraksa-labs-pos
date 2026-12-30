<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Masa coba / langganan yang lewat ditandai kedaluwarsa setiap hari.
Schedule::command('subscriptions:expire')->dailyAt('00:10')->withoutOverlapping()->onOneServer();
