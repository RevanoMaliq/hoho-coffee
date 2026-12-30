<?php

namespace App\Services;

use App\Enums\OrderMethod;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\Cache;

/**
 * Barista tiruan, hanya ada di prototipe. Selama tidak ada yang membuka layar barista, pesanan contoh berjalan sendiri
 * dan jauh lebih cepat dari aslinya. Jadi orang yang mencoba sendirian tetap melihat pesanannya sampai selesai.
 */
class DemoBarista
{
    /** Detik di setiap tahap. Sama dengan PACE di resources/app/api/mock.ts. */
    private const START = 8;

    private const ITEM = 6;

    private const PACK = 4;

    private const PICKUP = 25;

    private const COURIER = 10;

    private const RIDE = 15;

    public function __construct(private readonly OrderFlow $flow) {}

    /** Ada orang di layar barista, jadi tiruannya istirahat. Layar itu memperbarui diri tiap beberapa detik. */
    public function rest(string $board): void
    {
        if (config('hoho.prototype')) {
            Cache::put("barista:{$board}", true, 15);
        }
    }

    /** Dipanggil setiap kali ponsel pembeli menanyakan pesanannya. Paling jauh satu langkah sekali panggil. */
    public function work(Order $order): void
    {
        if (! config('hoho.prototype') || ! $order->is_demo || ! $order->status->isOpen() || Cache::has("barista:gerai-{$order->store_id}") || Cache::has("barista:pesanan-{$order->id}")) {
            return;
        }
        // Dua layar yang bertanya bersamaan tidak boleh memajukan pesanan dua kali.
        Cache::lock("barista:kerja-{$order->id}", 5)->get(fn () => $this->step($order->refresh()->load('items', 'events')));
    }

    private function step(Order $order): void
    {
        $last = max($order->events->last()?->created_at, $order->items->max('done_at'));
        $idle = $last ? $last->diffInSeconds(now()) : 0;
        $next = $order->items->firstWhere('done_at', null);

        if ($order->status === OrderStatus::Diracik && $next) {
            if ($idle >= self::ITEM) {
                $next->update(['done_at' => now()]);
            }

            return;
        }
        $wait = match ($order->status) {
            OrderStatus::Diterima => $order->scheduled_at && $order->promised_at?->gt(now()->addMinutes(30)) ? null : self::START,
            OrderStatus::Diracik => self::PACK,
            OrderStatus::Siap => $order->method === OrderMethod::Antar ? self::COURIER : self::PICKUP,
            OrderStatus::Diantar => self::RIDE,
            default => null,
        };
        if ($wait !== null && $idle >= $wait) {
            $this->flow->advance($order);
        }
    }
}
