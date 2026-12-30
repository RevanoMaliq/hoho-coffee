<?php

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

if (! function_exists('rupiah')) {
    /** 1225000 menjadi "Rp1.225.000". */
    function rupiah(int|float|null $amount): string
    {
        return 'Rp'.number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('jam')) {
    /** Jam gaya Indonesia, "08.30". Menerima tanggal, "08:30", atau "08:30:00". */
    function jam(CarbonInterface|string|null $time): string
    {
        if ($time === null) {
            return '';
        }

        return $time instanceof CarbonInterface ? $time->format('H.i') : str_replace(':', '.', substr($time, 0, 5));
    }
}

if (! function_exists('tanggal')) {
    /** Tanggal dalam bahasa Indonesia, mis. "Senin, 28 Desember 2026". */
    function tanggal(CarbonInterface|string $date, string $format = 'dddd, D MMMM YYYY'): string
    {
        return ($date instanceof CarbonInterface ? $date : Carbon::parse($date))->locale('id')->isoFormat($format);
    }
}

if (! function_exists('angka')) {
    function angka(int|float|null $number, int $decimals = 0): string
    {
        return number_format((float) $number, $decimals, ',', '.');
    }
}

if (! function_exists('rupiah_singkat')) {
    /** Untuk sumbu grafik: 1250000 menjadi "Rp1,25 jt". */
    function rupiah_singkat(int|float $amount): string
    {
        foreach (['M' => 1_000_000_000, 'jt' => 1_000_000, 'rb' => 1_000] as $unit => $size) {
            if ($amount >= $size) {
                return 'Rp'.rtrim(rtrim(number_format($amount / $size, 2, ',', '.'), '0'), ',')."\u{00A0}{$unit}";
            }
        }

        return rupiah($amount);
    }
}

if (! function_exists('terbilang')) {
    /** 3 menjadi "tiga". Di atas sepuluh tetap angka. Pasangannya di aplikasi: resources/app/lib/format.ts. */
    function terbilang(int $number): string
    {
        return ['nol', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh'][$number] ?? (string) $number;
    }
}

if (! function_exists('berderet')) {
    /** ["A", "B", "C"] menjadi "A, B, dan C". */
    function berderet(iterable $words): string
    {
        $words = collect($words);

        return $words->join(', ', $words->count() > 2 ? ', dan ' : ' dan ');
    }
}
