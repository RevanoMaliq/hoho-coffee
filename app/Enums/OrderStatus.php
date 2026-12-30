<?php

namespace App\Enums;

enum OrderStatus: string
{
    case MenungguBayar = 'menunggu_bayar';
    case Diterima = 'diterima';
    case Diracik = 'diracik';
    case Siap = 'siap';
    case Diantar = 'diantar';
    case Selesai = 'selesai';
    case Batal = 'batal';

    public function label(): string
    {
        return match ($this) {
            self::MenungguBayar => 'Belum dibayar',
            self::Diterima => 'Masuk',
            self::Diracik => 'Diracik',
            self::Siap => 'Siap',
            self::Diantar => 'Diantar',
            self::Selesai => 'Selesai',
            self::Batal => 'Dibatalkan',
        };
    }

    /** Tulisan tombol yang membawa pesanan ke status ini. */
    public function actionLabel(OrderMethod $method): string
    {
        return match ($this) {
            self::MenungguBayar => 'Kembalikan ke belum dibayar',
            self::Diterima => 'Kembalikan ke masuk',
            self::Diracik => 'Mulai racik',
            self::Siap => 'Tandai siap',
            self::Diantar => 'Kurir berangkat',
            self::Selesai => match ($method) {
                OrderMethod::Ambil => 'Sudah diambil',
                OrderMethod::Meja => 'Sudah di meja',
                OrderMethod::Antar => 'Sudah sampai',
            },
            self::Batal => 'Batalkan',
        };
    }

    /** @return list<self> urutan yang dilalui pesanan */
    public static function steps(OrderMethod $method): array
    {
        return $method === OrderMethod::Antar
            ? [self::MenungguBayar, self::Diterima, self::Diracik, self::Siap, self::Diantar, self::Selesai]
            : [self::MenungguBayar, self::Diterima, self::Diracik, self::Siap, self::Selesai];
    }

    public function next(OrderMethod $method): ?self
    {
        $steps = self::steps($method);
        $at = array_search($this, $steps, true);

        return $at === false ? null : ($steps[$at + 1] ?? null);
    }

    /** Mundur satu langkah untuk memperbaiki salah tekan. Pembayaran tidak bisa dibatalkan dengan cara ini. */
    public function previous(OrderMethod $method): ?self
    {
        $steps = self::steps($method);
        $at = array_search($this, $steps, true);

        return $at === false || $at < 2 ? null : $steps[$at - 1];
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Selesai, self::Batal], true);
    }

    /** @return list<string> pesanan yang masih menjadi pekerjaan barista */
    public static function queueValues(): array
    {
        return [self::Diterima->value, self::Diracik->value];
    }

    /** @return list<string> */
    public static function openValues(): array
    {
        return array_values(array_map(fn (self $s) => $s->value, array_filter(self::cases(), fn (self $s) => $s->isOpen())));
    }
}
