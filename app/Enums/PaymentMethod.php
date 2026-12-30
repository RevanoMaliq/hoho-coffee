<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Qris = 'qris';
    case Kasir = 'kasir';

    public function label(): string
    {
        return match ($this) {
            self::Qris => 'QRIS',
            self::Kasir => 'Bayar di kasir',
        };
    }
}
