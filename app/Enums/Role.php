<?php

namespace App\Enums;

enum Role: string
{
    case Pemilik = 'pemilik';
    case Admin = 'admin';
    case Petugas = 'petugas';

    public function label(): string
    {
        return match ($this) {
            self::Pemilik => 'Pemilik',
            self::Admin => 'Admin',
            self::Petugas => 'Barista',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Pemilik => 'Melihat dan mengubah semuanya, termasuk pengguna dan pengaturan.',
            self::Admin => 'Mengurus pesanan, menu, voucher, dan semua gerai. Tidak bisa mengubah pengguna dan aturan.',
            self::Petugas => 'Mengurus pesanan dan menu habis di gerainya sendiri.',
        };
    }

    /** Barista hanya bekerja di satu gerai, dua peran lain melihat semua gerai. */
    public function seesAllStores(): bool
    {
        return $this !== self::Petugas;
    }
}
