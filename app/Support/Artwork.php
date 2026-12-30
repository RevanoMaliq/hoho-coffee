<?php

namespace App\Support;

use App\Models\Product;
use App\Models\Store;
use Carbon\CarbonInterface;

/**
 * Gambar tiga dimensi di public/gambar/3d. Daftar nama dan lebarnya sama dengan yang dipakai aplikasi
 * pembeli (resources/app/art/gambar.json), jadi halaman yang dikirim server tidak pernah menunjuk berkas yang tidak ada.
 */
final class Artwork
{
    /** @var array<string, list<int>>|null */
    private static ?array $widths = null;

    public static function url(string $name, ?int $width = null): string
    {
        $widths = self::widths($name);
        $width ??= $widths === [] ? 0 : max($widths);

        return asset("gambar/3d/{$name}-{$width}.webp");
    }

    public static function srcset(string $name): string
    {
        return implode(', ', array_map(fn (int $w) => self::url($name, $w)." {$w}w", self::widths($name)));
    }

    /** Nama gambar satu menu dalam racikan biasa. Pasangannya imageFor() di resources/app/art/images.ts. */
    public static function nameOf(Product $product): string
    {
        return $product->kind === 'makanan' ? $product->art : "{$product->art}-es2";
    }

    /**
     * Cahaya di gerai menurut jamnya: siang, sore, atau malam. Pasangannya phaseOf() di resources/app/lib/day.ts.
     * Saat gerai tutup yang dipakai suasana setelah buka, sama seperti halaman depan.
     */
    public static function shopPhase(Store $store, ?CarbonInterface $at = null): string
    {
        $at ??= now();
        $minutes = $at->hour * 60 + $at->minute;
        if (! $store->isOpenAt($at)) {
            return 'siang';
        }

        return match (true) {
            $minutes >= 330 && $minutes < 930 => 'siang',
            $minutes >= 930 && $minutes < 1070 => 'sore',
            default => 'malam',
        };
    }

    /** @return list<int> */
    private static function widths(string $name): array
    {
        self::$widths ??= json_decode((string) file_get_contents(resource_path('app/art/gambar.json')), true) ?? [];

        return self::$widths[$name] ?? [];
    }
}
