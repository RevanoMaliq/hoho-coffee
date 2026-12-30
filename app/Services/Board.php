<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Store;
use App\Models\User;
use App\Support\WriteTransaction;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/** Layar barista: pesanan yang sedang berjalan di satu gerai. */
class Board
{
    public const ACTIONS = ['maju', 'mundur', 'bayar', 'batal', 'item'];

    public function __construct(private readonly OrderFlow $flow, private readonly OrderView $view, private readonly WaitTime $wait, private readonly DemoBarista $barista) {}

    /** @return array<string, mixed> */
    public function forStore(Store $store): array
    {
        $this->barista->rest("gerai-{$store->id}");
        $this->flow->closeUnpaid($store);
        $orders = Order::query()->with('items', 'store')->where('store_id', $store->id)->open()->recent(48)->orderBy('id')->get();
        $today = Order::query()->where('store_id', $store->id)->where('day', $store->businessDay(now())->toDateString());

        return [
            ...$this->payload($orders),
            'store' => ['slug' => $store->slug, 'name' => $store->name, 'status' => $store->statusNow(), 'pausedUntil' => $store->isPaused() ? $store->paused_until->toIso8601String() : null],
            'wait' => $this->wait->range($this->wait->drinksAhead($store), 1, false, $store->bar_count),
            'doneToday' => (clone $today)->where('status', OrderStatus::Selesai)->count(),
        ];
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return array{orders: list<array<string, mixed>>, now: string}
     */
    public function payload(Collection $orders): array
    {
        return ['orders' => $orders->map(fn (Order $order) => $this->view->forBoard($order))->values()->all(), 'now' => now()->toIso8601String()];
    }

    /** @param array{item?: int|null, reason?: string|null} $data */
    public function act(Order $order, string $action, ?User $by = null, array $data = []): void
    {
        match ($action) {
            'maju' => $this->flow->advance($order, $by),
            'mundur' => $this->flow->rewind($order, $by),
            'bayar' => $this->flow->pay($order, $by),
            'batal' => $this->flow->cancel($order, $by, $data['reason'] ?? null),
            'item' => $this->toggle($order, (int) ($data['item'] ?? 0), $by),
            default => throw ValidationException::withMessages(['aksi' => 'Tombol ini tidak dikenal.']),
        };
    }

    /** Mencentang satu minuman. Centang pertama ikut memindahkan pesanan ke "Diracik". */
    private function toggle(Order $order, int $itemId, ?User $by): void
    {
        WriteTransaction::run(function () use ($order, $itemId, $by) {
            $item = OrderItem::query()->where('order_id', $order->id)->findOrFail($itemId);
            if (! in_array($order->status, [OrderStatus::Diterima, OrderStatus::Diracik], true)) {
                throw ValidationException::withMessages(['item' => 'Pesanan ini sudah tidak diracik.']);
            }
            $item->update(['done_at' => $item->done_at ? null : now()]);
            if ($order->status === OrderStatus::Diterima && $item->done_at) {
                $this->flow->advance($order, $by);
            }
        });
    }
}
