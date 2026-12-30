<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Belum = 'belum';
    case Lunas = 'lunas';
    case PerluDikembalikan = 'perlu_dikembalikan';
    case Dikembalikan = 'dikembalikan';

    public function label(): string
    {
        return match ($this) {
            self::Belum => 'Belum dibayar',
            self::Lunas => 'Lunas',
            self::PerluDikembalikan => 'Perlu dikembalikan',
            self::Dikembalikan => 'Sudah dikembalikan',
        };
    }
}
