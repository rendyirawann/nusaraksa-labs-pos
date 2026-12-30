<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Masa coba / langganan yang lewat ditandai kedaluwarsa setiap hari.
Schedule::command('subscriptions:expire')->dailyAt('00:10')->withoutOverlapping()->onOneServer();

// Seed hanya bila database masih kosong (dipakai start-dev.bat agar data tidak dobel).
Artisan::command('db:seed-if-empty', function () {
    if (User::query()->exists()) {
        $this->info('Database sudah berisi pengguna, seed dilewati.');

        return 0;
    }

    return $this->call('db:seed', ['--force' => true]);
})->purpose('Jalankan db:seed hanya bila tabel users masih kosong');
