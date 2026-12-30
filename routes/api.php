<?php

use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\DemoController;
use App\Http\Controllers\Api\GroupController;
use App\Http\Controllers\Api\MemberController;
use App\Http\Controllers\Api\OrderController;
use Illuminate\Support\Facades\Route;

/*
 * Dipakai aplikasi pembeli. Tanpa sesi dan tanpa kuki: ponsel dikenali dari header X-Perangkat,
 * dan setiap pesanan hanya bisa dibuka dengan token acaknya.
 */

Route::middleware('throttle:baca')->group(function () {
    Route::get('/awal', [CatalogController::class, 'show'])->name('api.awal');
    Route::get('/meja/{token}', [CatalogController::class, 'table'])->name('api.meja');
    Route::get('/saya', [MemberController::class, 'show'])->name('api.saya');
    Route::get('/pesanan', [OrderController::class, 'index'])->name('api.pesanan');
    Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('api.pesanan.lihat');
    Route::get('/bareng/{group}', [GroupController::class, 'show'])->name('api.bareng.lihat');
    Route::post('/hitung', [OrderController::class, 'quote'])->name('api.hitung');
    Route::post('/demo/papan', [DemoController::class, 'board'])->name('api.demo.papan');
});

Route::middleware('throttle:tulis')->group(function () {
    Route::post('/pesanan', [OrderController::class, 'store'])->name('api.pesanan.simpan')->middleware('throttle:pesan');
    Route::post('/pesanan/{order}/bayar-contoh', [OrderController::class, 'payDemo'])->name('api.pesanan.bayar');
    Route::post('/pesanan/{order}/waktunya-contoh', [OrderController::class, 'dueDemo'])->name('api.pesanan.waktunya');
    Route::post('/pesanan/{order}/batal', [OrderController::class, 'cancel'])->name('api.pesanan.batal');
    Route::post('/pesanan/{order}/pendapat', [OrderController::class, 'feedback'])->name('api.pesanan.pendapat');
    Route::post('/bareng', [GroupController::class, 'store'])->name('api.bareng.buat');
    Route::post('/bareng/{group}/ikut', [GroupController::class, 'join'])->name('api.bareng.ikut');
    Route::put('/bareng/{group}/isi', [GroupController::class, 'fill'])->name('api.bareng.isi');
    Route::put('/bareng/{group}/kunci', [GroupController::class, 'lock'])->name('api.bareng.kunci');
    Route::post('/demo/pesanan/{order}', [DemoController::class, 'act'])->name('api.demo.aksi');
});
