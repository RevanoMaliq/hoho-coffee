<?php

namespace App\Support;

/** Nomor telepon Indonesia. Disimpan sebagai 62812..., ditampilkan sebagai 0812-3456-7890. */
final class Phone
{
    public static function normalize(?string $number): string
    {
        $digits = preg_replace('/\D+/', '', (string) $number);

        return match (true) {
            $digits === '' => '',
            str_starts_with($digits, '62') => $digits,
            str_starts_with($digits, '0') => '62'.substr($digits, 1),
            default => '62'.$digits,
        };
    }

    public static function isMobile(?string $number): bool
    {
        return (bool) preg_match('/^628\d{7,11}$/', self::normalize($number));
    }

    public static function display(?string $number): string
    {
        $digits = self::normalize($number);
        if ($digits === '') {
            return '';
        }
        $local = '0'.substr($digits, 2);

        return str_starts_with($local, '08') ? implode('-', array_filter([substr($local, 0, 4), substr($local, 4, 4), substr($local, 8)])) : $local;
    }

    /** Tautan tel: untuk nomor apa pun, termasuk "(031) 8431855". */
    public static function tel(?string $number): string
    {
        return 'tel:+'.self::normalize($number);
    }

    public static function whatsapp(?string $number, string $message): string
    {
        return 'https://wa.me/'.self::normalize($number).'?text='.rawurlencode($message);
    }
}
