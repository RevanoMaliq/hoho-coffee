<?php

namespace App\Support;

/** Kata sandi sementara yang mudah dibacakan di telepon, mis. "hoho-K7M4-P9XD". */
final class TemporaryPassword
{
    public static function make(): string
    {
        $letters = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $part = fn () => implode('', array_map(fn () => $letters[random_int(0, strlen($letters) - 1)], range(1, 4)));

        return "hoho-{$part()}-{$part()}";
    }
}
