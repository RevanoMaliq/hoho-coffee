<?php

use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

/*
 * Halaman pembeli. Isinya aplikasi satu halaman di resources/app, tetapi setiap alamat tetap mengirim judul,
 * ringkasan, dan isi yang bisa dibaca mesin pencari. Alamat "/" memperkenalkan kedainya, "/pesan" awal pemesanan. API-nya di routes/api.php, panel di routes/kelola.php.
 */

Route::get('/', [ShopController::class, 'home'])->name('beranda');
Route::get('/pesan', [ShopController::class, 'order'])->name('pesan');
Route::get('/menu', [ShopController::class, 'menu'])->name('menu');
Route::get('/menu/{product}', [ShopController::class, 'product'])->name('menu.lihat');
Route::get('/gerai', [ShopController::class, 'stores'])->name('gerai');
Route::get('/gerai/{store}', [ShopController::class, 'store'])->name('gerai.lihat');
Route::get('/catatan', [ShopController::class, 'notes'])->name('catatan');
Route::get('/privasi', [ShopController::class, 'privacy'])->name('privasi');

// Halaman pribadi: tidak ada yang perlu dibaca mesin pencari.
foreach (['keranjang', 'pesanan', 'pesanan/{token}', 'kartu', 'm/{token}', 'bareng', 'demo'] as $path) {
    Route::get("/{$path}", [ShopController::class, 'app']);
}
Route::get('/bareng/{token}', [ShopController::class, 'group']);

Route::get('/manifest.webmanifest', [ShopController::class, 'manifest'])->name('manifest');
Route::get('/sitemap.xml', [ShopController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [ShopController::class, 'robots'])->name('robots');
