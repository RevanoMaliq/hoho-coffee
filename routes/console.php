<?php

use App\Models\GroupOrder;
use App\Services\OrderFlow;
use Illuminate\Support\Facades\Schedule;

/*
 * Berjalan bila cron hosting menjalankan "php artisan schedule:run" tiap menit.
 * Tanpa cron pun pesanan yang tidak dibayar tetap ditutup saat layar barista atau halaman pesanannya dibuka.
 */
Schedule::call(fn () => app(OrderFlow::class)->closeUnpaid())
    ->name('tutup-pesanan-tidak-dibayar')->everyFiveMinutes();

Schedule::call(fn () => GroupOrder::query()->where('status', '!=', GroupOrder::DIPESAN)->where('updated_at', '<', now()->subDay())->delete())
    ->name('hapus-pesan-bareng-lama')->daily();
