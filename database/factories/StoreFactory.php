<?php

namespace Database\Factories;

use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Store> */
class StoreFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Gerai '.fake()->unique()->numerify('###');

        return [
            'slug' => Str::slug($name), 'letter' => fake()->unique()->lexify('??'), 'name' => $name, 'address' => fake()->streetAddress(), 'phone' => '6281200000000',
            'latitude' => -7.26, 'longitude' => 112.74, 'bar_count' => 1, 'has_delivery' => true, 'has_tables' => true, 'is_active' => true,
        ];
    }

    /** Buka setiap hari. Jam tutup yang lebih kecil dari jam buka berarti lewat tengah malam. */
    public function open(string $from = '10:00', string $to = '00:00'): static
    {
        return $this->afterCreating(fn (Store $store) => $store->hours()->createMany(
            array_map(fn (int $weekday) => ['weekday' => $weekday, 'opens_at' => $from, 'closes_at' => $to], array_keys(Store::WEEKDAYS)),
        ));
    }
}
