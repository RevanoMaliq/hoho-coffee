<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Transaksi untuk pekerjaan yang membaca dulu, lalu menulis.
 *
 * SQLite hanya mengizinkan satu penulis. Kalau dua transaksi sama-sama sudah membaca, yang kedua langsung ditolak
 * dengan "database is locked". Karena itu kunci tulisnya diambil di awal, sehingga yang kedua menunggu giliran.
 * Di MySQL tidak perlu, karena di sana barisnya dikunci dengan lockForUpdate().
 */
final class WriteTransaction
{
    /**
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public static function run(Closure $work): mixed
    {
        return DB::transaction(function () use ($work) {
            if (DB::getDriverName() === 'sqlite') {
                DB::table('settings')->where('key', '')->delete();
            }

            return $work();
        });
    }
}
