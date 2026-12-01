<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jaringan jalan OSM berubah pelan; impor ulang tiap bulan agar peta tidak usang.
// Aktifkan cron `php artisan schedule:run` tiap menit di server (lihat docs/DOCKER-DEPLOY.md).
Schedule::command('roads:import')
    ->monthlyOn(1, '02:00')
    ->timezone('Asia/Makassar')
    ->withoutOverlapping();

// Cadangan harian: satu-satunya perlindungan bila volume database rusak atau terhapus.
Schedule::command('db:backup --keep=7')
    ->dailyAt('01:00')
    ->timezone('Asia/Makassar')
    ->withoutOverlapping();

// Arsip laporan: COMPLETED lebih dari 14 hari dipindah ke CLOSED (keputusan rapat).
Schedule::command('complaints:auto-close --days=14')
    ->dailyAt('03:00')
    ->timezone('Asia/Makassar')
    ->withoutOverlapping();
