<?php

namespace App\Enums;

enum OrderMethod: string
{
    case Ambil = 'ambil';
    case Antar = 'antar';
    case Meja = 'meja';

    public function label(): string
    {
        return match ($this) {
            self::Ambil => 'Ambil sendiri',
            self::Antar => 'Diantar',
            self::Meja => 'Minum di sini',
        };
    }
}
