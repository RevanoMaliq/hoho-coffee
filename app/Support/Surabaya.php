<?php

namespace App\Support;

/**
 * Titik tengah kira-kira 31 kecamatan di Surabaya. Dipakai untuk mencari gerai terdekat dan
 * memperkirakan ongkir saat pembeli tidak membagikan lokasinya. Bukan titik resmi.
 */
final class Surabaya
{
    /** @var array<string, array{0: float, 1: float}> */
    public const AREAS = [
        'Asemrowo' => [-7.248, 112.705], 'Benowo' => [-7.233, 112.645], 'Bubutan' => [-7.247, 112.730], 'Bulak' => [-7.233, 112.789],
        'Dukuh Pakis' => [-7.290, 112.696], 'Gayungan' => [-7.333, 112.724], 'Genteng' => [-7.260, 112.748], 'Gubeng' => [-7.279, 112.756],
        'Gunung Anyar' => [-7.337, 112.793], 'Jambangan' => [-7.323, 112.715], 'Karang Pilang' => [-7.333, 112.696], 'Kenjeran' => [-7.225, 112.770],
        'Krembangan' => [-7.231, 112.725], 'Lakarsantri' => [-7.308, 112.650], 'Mulyorejo' => [-7.264, 112.792], 'Pabean Cantian' => [-7.219, 112.734],
        'Pakal' => [-7.237, 112.623], 'Rungkut' => [-7.323, 112.777], 'Sambikerep' => [-7.274, 112.652], 'Sawahan' => [-7.274, 112.722],
        'Semampir' => [-7.215, 112.750], 'Simokerto' => [-7.239, 112.754], 'Sukolilo' => [-7.290, 112.797], 'Sukomanunggal' => [-7.270, 112.698],
        'Tambaksari' => [-7.250, 112.764], 'Tandes' => [-7.259, 112.678], 'Tegalsari' => [-7.274, 112.736], 'Tenggilis Mejoyo' => [-7.320, 112.759],
        'Wiyung' => [-7.313, 112.693], 'Wonocolo' => [-7.319, 112.741], 'Wonokromo' => [-7.301, 112.739],
    ];

    /** @return array{0: float, 1: float}|null */
    public static function find(?string $area): ?array
    {
        return self::AREAS[$area] ?? null;
    }
}
