<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Aturan yang bisa diubah pemilik dari panel.
 * Semua angka awal di bawah ini adalah usulan, bukan aturan resmi HOHO Coffee.
 */
class Settings
{
    public const DEFAULTS = [
        // Kartu setia
        'card_windows' => 8,            // jumlah lampu di kartu, satu minuman menyalakan satu
        'reward_max' => 25000,          // nilai minuman gratis paling tinggi

        // Perkiraan waktu
        'prep_minutes' => 4,            // waktu dasar tiap pesanan
        'drink_seconds' => 90,          // tambahan untuk setiap minuman di antrean
        'food_minutes' => 9,            // paling cepat bila ada makanan
        'slot_minutes' => 15,
        'days_ahead' => 1,              // bisa memesan untuk besok

        // Antar
        'delivery_radius' => 7,         // kilometer
        'delivery_base' => 8000,
        'delivery_base_km' => 2,
        'delivery_per_km' => 2500,
        'delivery_min' => 30000,        // belanja paling sedikit
        'delivery_minutes_per_km' => 4,

        // Lain-lain
        'unpaid_minutes' => 15,         // pesanan yang tidak dibayar dibatalkan sendiri
        'app_commission' => 20,         // persen, untuk menghitung komisi yang tidak perlu dibayar
        'price_note' => 'Harga dari menu GoFood April 2023, jadi bisa sudah berubah.',
    ];

    /** @var array<string, mixed>|null */
    private ?array $values = null;

    public function get(string $key): mixed
    {
        return $this->all()[$key] ?? null;
    }

    public function int(string $key): int
    {
        return (int) $this->get($key);
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->values ??= array_replace(
            self::DEFAULTS,
            DB::table('settings')->pluck('value', 'key')->map(fn ($value) => json_decode($value, true))->all(),
        );
    }

    /** @param array<string, mixed> $values */
    public function put(array $values): void
    {
        $rows = collect($values)->only(array_keys(self::DEFAULTS))
            ->map(fn ($value, $key) => ['key' => $key, 'value' => json_encode($value)])->values()->all();

        DB::table('settings')->upsert($rows, ['key'], ['value']);
        $this->values = null;
    }
}
