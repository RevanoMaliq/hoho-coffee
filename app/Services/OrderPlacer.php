<?php

namespace App\Services;

use App\Enums\OrderMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\GroupOrder;
use App\Models\Member;
use App\Models\Order;
use App\Models\Store;
use App\Models\StoreTable;
use App\Models\User;
use App\Support\WriteTransaction;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Validation\ValidationException;

/** Mencatat pesanan baru, dari ponsel pembeli maupun yang diketik di kasir. */
class OrderPlacer
{
    public function __construct(private readonly Loyalty $loyalty, private readonly OrderFlow $flow) {}

    /**
     * Hitungan dibuat ulang di dalam transaksi, jadi voucher, hadiah, dan menu habis tidak bisa dipakai dua kali bersamaan.
     *
     * @param  Closure(?Member): Quote  $quote
     * @param  array{name: string, phone?: string|null, note?: string|null, address?: string|null, area?: string|null}  $customer
     */
    public function place(
        Store $store, OrderMethod $method, PaymentMethod $payment, Closure $quote, array $customer, ?Member $member = null, ?StoreTable $table = null,
        ?CarbonImmutable $scheduledAt = null, ?int $expectedTotal = null, ?GroupOrder $group = null, ?User $by = null,
    ): Order {
        return WriteTransaction::run(function () use ($store, $method, $payment, $quote, $customer, $member, $table, $scheduledAt, $expectedTotal, $group, $by) {
            // Baris gerai dikunci supaya dua pesanan tidak mendapat nomor antrean yang sama.
            Store::query()->whereKey($store->id)->lockForUpdate()->first();
            $member = $member ? $this->saveMember($member, $customer) : null;
            $result = $quote($member);
            $this->guard($result, $expectedTotal);

            $now = CarbonImmutable::now();
            $day = $store->businessDay($scheduledAt ?? $now);
            $order = Order::create([
                'token' => Order::newToken(), 'store_id' => $store->id, 'day' => $day, 'number' => $this->nextNumber($store, $day),
                'store_table_id' => $table?->id, 'table_name' => $table?->name, 'member_id' => $member?->id, 'user_id' => $by?->id,
                'status' => OrderStatus::MenungguBayar, 'method' => $method, 'channel' => $by ? 'kasir' : ($table ? 'meja' : 'web'),
                'customer_name' => $customer['name'], 'customer_phone' => $customer['phone'] ?? null, 'note' => $customer['note'] ?? null,
                'address' => $method === OrderMethod::Antar ? ($customer['address'] ?? null) : null, 'area' => $method === OrderMethod::Antar ? ($customer['area'] ?? null) : null,
                'distance_km' => $result->distance, 'scheduled_at' => $scheduledAt,
                'subtotal' => $result->subtotal, 'reward_discount' => $result->rewardDiscount, 'voucher_discount' => $result->voucherDiscount,
                'delivery_fee' => $result->deliveryFee, 'total' => $result->total(), 'voucher_id' => $result->voucher?->id, 'voucher_code' => $result->voucher?->code,
                'payment_method' => $payment, 'payment_status' => PaymentStatus::Belum, 'item_count' => $result->items(), 'drink_count' => $result->drinks(),
                'is_group' => $group !== null, 'is_demo' => (bool) config('hoho.prototype'),
            ]);
            $order->setRelation('store', $store);
            $order->items()->createMany($result->lines->map(fn (Line $line) => $line->toOrderItem())->all());
            $order->events()->create(['status' => $order->status, 'user_id' => $by?->id]);
            if ($member && $result->rewardDiscount > 0) {
                $this->loyalty->spend($member, $order);
            }
            $group?->update(['status' => GroupOrder::DIPESAN, 'order_id' => $order->id]);

            // Pesanan yang gratis seluruhnya tidak perlu menunggu pembayaran.
            if ($order->total === 0) {
                $this->flow->pay($order, $by);
            }

            return $order;
        });
    }

    private function guard(Quote $quote, ?int $expectedTotal): void
    {
        if ($quote->problems) {
            throw ValidationException::withMessages(['pesanan' => array_column($quote->problems, 'message')]);
        }
        if ($quote->lines->isEmpty()) {
            throw ValidationException::withMessages(['pesanan' => 'Keranjangnya masih kosong.']);
        }
        if ($expectedTotal !== null && $expectedTotal !== $quote->total()) {
            throw ValidationException::withMessages(['total' => 'Totalnya berubah menjadi '.rupiah($quote->total()).'. Periksa lagi sebelum memesan.']);
        }
    }

    private function nextNumber(Store $store, CarbonImmutable $day): int
    {
        return (int) Order::query()->where('store_id', $store->id)->where('day', $day->toDateString())->max('number') + 1;
    }

    /** Kartu baru tersimpan saat pesanan pertama, bukan saat orang sekadar melihat-lihat. */
    private function saveMember(Member $member, array $customer): Member
    {
        if ($member->exists) {
            $member = Member::query()->lockForUpdate()->findOrFail($member->id);
        } else {
            $member->is_demo = (bool) config('hoho.prototype');
        }
        $member->fill(['name' => $customer['name'], 'phone' => $customer['phone'] ?? $member->phone])->save();

        return $member;
    }
}
