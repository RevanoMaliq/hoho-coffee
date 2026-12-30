<?php

namespace Database\Factories;

use App\Enums\OrderMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Store;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pesanan selesai yang sudah dibayar, isinya satu Aren Latte.
 *
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /** Mulai dari 101 supaya tidak pernah sama dengan nomor pesanan yang dibuat lewat API di uji yang sama. */
    private static int $number = 101;

    public function definition(): array
    {
        return [
            'token' => fn () => Order::newToken(), 'store_id' => Store::factory(), 'day' => now()->toDateString(),
            'number' => fn () => self::$number++,
            'status' => OrderStatus::Selesai, 'method' => OrderMethod::Ambil, 'channel' => 'web', 'customer_name' => 'Dewi', 'customer_phone' => '6281234567890',
            'subtotal' => 20000, 'total' => fn (array $a) => $a['subtotal'], 'payment_method' => PaymentMethod::Qris, 'payment_status' => PaymentStatus::Lunas,
            'item_count' => 1, 'drink_count' => 1, 'paid_at' => now(), 'completed_at' => now(),
        ];
    }

    /** Pesanan pada waktu tertentu, supaya laporan per jam dan per hari bisa diuji. */
    public function at(string $time): static
    {
        $at = CarbonImmutable::parse($time);

        return $this->state(['day' => $at->toDateString(), 'paid_at' => $at, 'ready_at' => $at->addMinutes(6), 'completed_at' => $at->addMinutes(8), 'created_at' => $at]);
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Order $order) {
            $order->items()->create(['kind' => 'minuman', 'name' => 'Aren Latte', 'art' => 'aren-latte', 'price' => $order->subtotal, 'quantity' => 1, 'options' => []]);
            $order->events()->create(['status' => $order->status]);
        });
    }
}
