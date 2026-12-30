<?php

use App\Http\Controllers\Kelola\ActivityController;
use App\Http\Controllers\Kelola\AnnouncementController;
use App\Http\Controllers\Kelola\AuthController;
use App\Http\Controllers\Kelola\BoardController;
use App\Http\Controllers\Kelola\CashierController;
use App\Http\Controllers\Kelola\CategoryController;
use App\Http\Controllers\Kelola\CustomerController;
use App\Http\Controllers\Kelola\DashboardController;
use App\Http\Controllers\Kelola\FeedbackController;
use App\Http\Controllers\Kelola\OptionController;
use App\Http\Controllers\Kelola\OrderController;
use App\Http\Controllers\Kelola\ProductController;
use App\Http\Controllers\Kelola\ProfileController;
use App\Http\Controllers\Kelola\ReportController;
use App\Http\Controllers\Kelola\SettingController;
use App\Http\Controllers\Kelola\StopController;
use App\Http\Controllers\Kelola\StoreController;
use App\Http\Controllers\Kelola\TableController;
use App\Http\Controllers\Kelola\UserController;
use App\Http\Controllers\Kelola\VoucherController;
use Illuminate\Support\Facades\Route;

/* Panel untuk pemilik, admin, dan barista. Izin tiap peran ada di AppServiceProvider. */

Route::prefix('kelola')->name('kelola.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/masuk', [AuthController::class, 'show'])->name('masuk');
        Route::post('/masuk', [AuthController::class, 'login'])->name('masuk.kirim');
    });

    // auth.session: kata sandi yang diganti langsung mengeluarkan akun itu dari perangkat lain.
    Route::middleware(['auth', 'auth.session', 'panel'])->group(function () {
        Route::post('/keluar', [AuthController::class, 'logout'])->name('keluar');
        Route::get('/', DashboardController::class)->name('ringkasan');
        Route::post('/gerai-aktif', [DashboardController::class, 'chooseStore'])->name('gerai-aktif');
        Route::get('/denyut', [DashboardController::class, 'pulse'])->name('denyut');

        Route::get('/papan', [BoardController::class, 'show'])->name('papan');
        Route::get('/papan/isi', [BoardController::class, 'data'])->name('papan.isi');
        Route::post('/papan/jeda', [BoardController::class, 'pause'])->name('papan.jeda');
        Route::post('/papan/contoh', [BoardController::class, 'fill'])->name('papan.contoh');
        Route::post('/papan/pesanan/{order}', [BoardController::class, 'act'])->name('papan.aksi');

        Route::get('/kasir', [CashierController::class, 'show'])->name('kasir');
        Route::post('/kasir', [CashierController::class, 'store'])->name('kasir.simpan');

        Route::get('/pesanan', [OrderController::class, 'index'])->name('pesanan.index');
        Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('pesanan.lihat');
        Route::get('/pesanan/{order}/cetak', [OrderController::class, 'print'])->name('pesanan.cetak');
        Route::post('/pesanan/{order}/aksi', [OrderController::class, 'act'])->name('pesanan.aksi');
        Route::post('/pesanan/{order}/dikembalikan', [OrderController::class, 'refunded'])->name('pesanan.dikembalikan');

        Route::get('/habis', [StopController::class, 'index'])->name('habis');
        Route::post('/habis/{product}', [StopController::class, 'update'])->name('habis.ubah');

        Route::get('/profil', [ProfileController::class, 'edit'])->name('profil');
        Route::put('/profil', [ProfileController::class, 'update'])->name('profil.simpan');

        Route::middleware('can:kelola-menu')->group(function () {
            Route::get('/menu', [ProductController::class, 'index'])->name('menu.index');
            Route::put('/menu/harga', [ProductController::class, 'prices'])->name('menu.harga');
            Route::get('/menu/tambah', [ProductController::class, 'create'])->name('menu.tambah');
            Route::post('/menu', [ProductController::class, 'store'])->name('menu.simpan');
            Route::get('/menu/{product}', [ProductController::class, 'edit'])->name('menu.ubah');
            Route::put('/menu/{product}', [ProductController::class, 'update'])->name('menu.perbarui');
            Route::delete('/menu/{product}', [ProductController::class, 'destroy'])->name('menu.hapus');

            Route::get('/kategori', [CategoryController::class, 'index'])->name('kategori.index');
            Route::post('/kategori', [CategoryController::class, 'store'])->name('kategori.simpan');
            Route::put('/kategori/{category}', [CategoryController::class, 'update'])->name('kategori.perbarui');
            Route::delete('/kategori/{category}', [CategoryController::class, 'destroy'])->name('kategori.hapus');

            Route::get('/pilihan', [OptionController::class, 'index'])->name('pilihan.index');
            Route::post('/pilihan', [OptionController::class, 'store'])->name('pilihan.simpan');
            Route::put('/pilihan/{group}', [OptionController::class, 'update'])->name('pilihan.perbarui');
            Route::delete('/pilihan/{group}', [OptionController::class, 'destroy'])->name('pilihan.hapus');

            Route::get('/voucher', [VoucherController::class, 'index'])->name('voucher.index');
            Route::get('/voucher/tambah', [VoucherController::class, 'create'])->name('voucher.tambah');
            Route::post('/voucher', [VoucherController::class, 'store'])->name('voucher.simpan');
            Route::get('/voucher/{voucher}', [VoucherController::class, 'edit'])->name('voucher.ubah');
            Route::put('/voucher/{voucher}', [VoucherController::class, 'update'])->name('voucher.perbarui');
            Route::delete('/voucher/{voucher}', [VoucherController::class, 'destroy'])->name('voucher.hapus');
        });

        Route::middleware('can:kelola-gerai')->group(function () {
            Route::get('/gerai', [StoreController::class, 'index'])->name('gerai.index');
            Route::get('/gerai/tambah', [StoreController::class, 'create'])->name('gerai.tambah');
            Route::post('/gerai', [StoreController::class, 'store'])->name('gerai.simpan');
            Route::get('/gerai/{store}', [StoreController::class, 'edit'])->name('gerai.ubah');
            Route::put('/gerai/{store}', [StoreController::class, 'update'])->name('gerai.perbarui');
            Route::post('/libur', [StoreController::class, 'addClosure'])->name('libur.simpan');
            Route::delete('/libur/{closure}', [StoreController::class, 'removeClosure'])->name('libur.hapus');

            Route::get('/meja', [TableController::class, 'index'])->name('meja.index');
            Route::post('/gerai/{store}/meja', [TableController::class, 'store'])->name('meja.simpan');
            Route::get('/gerai/{store}/meja/cetak', [TableController::class, 'print'])->name('meja.cetak');
            Route::put('/meja/{table}', [TableController::class, 'update'])->name('meja.perbarui');
            Route::delete('/meja/{table}', [TableController::class, 'destroy'])->name('meja.hapus');

            Route::get('/pengumuman', [AnnouncementController::class, 'index'])->name('pengumuman.index');
            Route::post('/pengumuman', [AnnouncementController::class, 'store'])->name('pengumuman.simpan');
            Route::put('/pengumuman/{announcement}', [AnnouncementController::class, 'update'])->name('pengumuman.perbarui');
            Route::delete('/pengumuman/{announcement}', [AnnouncementController::class, 'destroy'])->name('pengumuman.hapus');
        });

        Route::middleware('can:lihat-laporan')->group(function () {
            Route::get('/laporan', [ReportController::class, 'index'])->name('laporan');
            Route::get('/laporan/unduh', [ReportController::class, 'export'])->name('laporan.unduh');
            Route::get('/pelanggan', [CustomerController::class, 'index'])->name('pelanggan');
            Route::get('/pelanggan/unduh', [CustomerController::class, 'export'])->name('pelanggan.unduh');
            Route::get('/pendapat', FeedbackController::class)->name('pendapat');
        });

        Route::middleware('can:kelola-pengguna')->group(function () {
            Route::get('/pengguna', [UserController::class, 'index'])->name('pengguna.index');
            Route::get('/pengguna/tambah', [UserController::class, 'create'])->name('pengguna.tambah');
            Route::post('/pengguna', [UserController::class, 'store'])->name('pengguna.simpan');
            Route::get('/pengguna/{user}', [UserController::class, 'edit'])->name('pengguna.ubah');
            Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('pengguna.perbarui');
            Route::post('/pengguna/{user}/sandi', [UserController::class, 'resetPassword'])->name('pengguna.sandi');
            Route::get('/riwayat', ActivityController::class)->name('riwayat');
        });

        Route::middleware('can:kelola-pengaturan')->group(function () {
            Route::get('/aturan', [SettingController::class, 'edit'])->name('pengaturan');
            Route::put('/aturan', [SettingController::class, 'update'])->name('pengaturan.simpan');
            Route::post('/aturan/contoh', [SettingController::class, 'renewDemo'])->name('contoh.buat');
            Route::delete('/aturan/contoh', [SettingController::class, 'clearDemo'])->name('contoh.hapus');
        });
    });
});
