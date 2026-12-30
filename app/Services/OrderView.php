<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Payments\PaymentGateway;
use Carbon\CarbonImmutable;

/** Bentuk pesanan yang dikirim ke ponsel pembeli dan ke layar barista. */
class OrderView
{
    public function __construct(private readonly OrderFlow $flow, private readonly PaymentGateway $gateway, private readonly WaitTime $wait) {}

    /** @return array<string, mixed> */
    public function forCustomer(Order $order): array
    {
        $waiting = $order->status === OrderStatus::MenungguBayar;

        return [
            ...$this->base($order),
            'subtotal' => $order->subtotal, 'rewardDiscount' => $order->reward_discount, 'voucherDiscount' => $order->voucher_discount, 'deliveryFee' => $order->delivery_fee,
            'voucherCode' => $order->voucher_code, 'phone' => $order->phoneDisplay() ?: null,
            // Barista perlu tahu kapan harus siap, pembeli yang menunggu di rumah perlu tahu kapan sampainya.
            'promisedAt' => $order->promised_at?->addMinutes($this->wait->ride($order->distance_km))->toIso8601String(),
            'payBefore' => $waiting ? $this->flow->payBefore($order)->toIso8601String() : null,
            'qr' => $waiting && $order->payment_method === PaymentMethod::Qris ? $this->gateway->qrFor($order) : null,
            'ahead' => in_array($order->status, [OrderStatus::Diterima, OrderStatus::Diracik], true) ? $this->ordersAhead($order) : 0,
            'canCancel' => $order->canBeCancelledByCustomer(), 'cancelReason' => $order->cancel_reason,
            'windows' => max(0, $order->drink_count - ($order->reward_discount > 0 ? 1 : 0)),
            'feedback' => $order->feedback?->score,
        ];
    }

    /** @return array<string, mixed> */
    public function forBoard(Order $order): array
    {
        return [...$this->base($order), 'phone' => $order->phoneDisplay() ?: null];
    }

    /** @return array<string, mixed> */
    private function base(Order $order): array
    {
        $iso = fn (?CarbonImmutable $at) => $at?->toIso8601String();

        return [
            'token' => $order->token, 'label' => $order->label(), 'status' => $order->status->value, 'method' => $order->method->value, 'channel' => $order->channel,
            'store' => $order->store->slug, 'table' => $order->table_name, 'name' => $order->customer_name, 'address' => $order->address, 'area' => $order->area, 'distance' => $order->distance_km,
            'note' => $order->note, 'total' => $order->total, 'paymentMethod' => $order->payment_method->value, 'paymentStatus' => $order->payment_status->value,
            'isGroup' => $order->is_group, 'isDemo' => $order->is_demo, 'itemCount' => $order->item_count, 'drinkCount' => $order->drink_count,
            'createdAt' => $order->created_at->toIso8601String(), 'scheduledAt' => $iso($order->scheduled_at), 'promisedAt' => $iso($order->promised_at), 'paidAt' => $iso($order->paid_at),
            'startedAt' => $iso($order->started_at), 'readyAt' => $iso($order->ready_at), 'completedAt' => $iso($order->completed_at),
            'items' => $order->items->map(fn (OrderItem $item) => [
                'id' => $item->id, 'product' => $item->product_id, 'kind' => $item->kind, 'name' => $item->name, 'art' => $item->art, 'price' => $item->price, 'quantity' => $item->quantity,
                'options' => $item->options ?? [], 'note' => $item->note, 'person' => $item->person, 'done' => $item->done_at !== null,
            ])->all(),
        ];
    }

    /** Berapa pesanan yang masih harus dikerjakan sebelum yang ini. */
    private function ordersAhead(Order $order): int
    {
        return Order::query()->where('store_id', $order->store_id)->inQueue()->whereKeyNot($order->id)->where('paid_at', '<', $order->paid_at ?? now())->count();
    }
}
