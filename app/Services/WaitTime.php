<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Store;
use App\Support\Settings;

/** Perkiraan menit sampai pesanan siap, dari antrean yang sedang berjalan. */
class WaitTime
{
    public function __construct(private readonly Settings $settings) {}

    /** Minuman yang masih harus diracik. */
    public function drinksAhead(Store $store): int
    {
        return (int) Order::query()->where('store_id', $store->id)->inQueue()->sum('drink_count');
    }

    /** Menit di jalan untuk pesanan yang diantar, nol untuk yang lain. */
    public function ride(?float $distance): int
    {
        return $distance === null ? 0 : (int) ceil($distance * $this->settings->int('delivery_minutes_per_km')) + 5;
    }

    /** @return array{0: int, 1: int} menit paling cepat dan paling lambat */
    public function range(int $drinksAhead, int $drinks, bool $hasFood, int $bars): array
    {
        $minutes = $this->settings->int('prep_minutes') + (int) ceil(($drinksAhead + $drinks) * $this->settings->int('drink_seconds') / 60 / max(1, $bars));
        if ($hasFood) {
            $minutes = max($minutes, $this->settings->int('food_minutes'));
        }

        return [$minutes, $minutes + max(3, (int) ceil($minutes * 0.3))];
    }

    /** @return array{0: int, 1: int} */
    public function forQuote(Quote $quote): array
    {
        [$from, $to] = $this->range($this->drinksAhead($quote->store), $quote->drinks(), $quote->hasFood(), $quote->store->bar_count);
        $ride = $this->ride($quote->distance);

        return [$from + $ride, $to + $ride];
    }
}
