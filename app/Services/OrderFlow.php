<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use App\Support\Settings;
use App\Support\WriteTransaction;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/** Memindahkan pesanan dari satu status ke status berikutnya, beserta semua akibatnya. */
class OrderFlow
{
    public function __construct(private readonly Loyalty $loyalty, private readonly WaitTime $wait, private readonly Settings $settings) {}

    /** Pembayaran diterima, jadi pesanan masuk ke antrean barista. Aman dipanggil dua kali. */
    public function pay(Order $order, ?User $by = null): void
    {
        $this->change($order, function (Order $fresh) use ($by) {
            if ($fresh->status !== OrderStatus::MenungguBayar) {
                if ($fresh->payment_status === PaymentStatus::Lunas) {
                    return;
                }
                $this->refuse($fresh);
            }
            $now = CarbonImmutable::now();
            $fresh->update(['status' => OrderStatus::Diterima, 'payment_status' => PaymentStatus::Lunas, 'paid_at' => $now, 'promised_at' => $this->promise($fresh, $now)]);
            $this->log($fresh, OrderStatus::Diterima, $by, 'Pembayaran diterima');
        });
    }

    /** Hanya untuk prototipe: pesanan terjadwal dianggap sudah waktunya, supaya yang mencoba tidak menunggu jamnya. */
    public function dueNow(Order $order): void
    {
        $this->change($order, function (Order $fresh) {
            if ($fresh->status !== OrderStatus::Diterima) {
                $this->refuse($fresh);
            }
            $fresh->scheduled_at = null;
            $fresh->update(['promised_at' => $this->promise($fresh, CarbonImmutable::now())]);
        });
    }

    public function advance(Order $order, ?User $by = null): void
    {
        $this->change($order, function (Order $fresh) use ($by) {
            $target = $fresh->status->next($fresh->method);
            if (! $target || $fresh->status === OrderStatus::MenungguBayar) {
                $this->refuse($fresh);
            }
            $this->set($fresh, $target, $by);
        });
    }

    /** Memperbaiki salah tekan. */
    public function rewind(Order $order, ?User $by = null): void
    {
        $this->change($order, function (Order $fresh) use ($by) {
            $target = $fresh->status->previous($fresh->method);
            if (! $target) {
                $this->refuse($fresh);
            }
            if ($fresh->status === OrderStatus::Selesai) {
                $this->loyalty->revoke($fresh);
            }
            $this->set($fresh, $target, $by);
        });
    }

    public function cancel(Order $order, ?User $by = null, ?string $reason = null): void
    {
        $this->change($order, function (Order $fresh) use ($by, $reason) {
            if (! $fresh->status->isOpen()) {
                $this->refuse($fresh);
            }
            $paid = $fresh->payment_status === PaymentStatus::Lunas && $fresh->total > 0;
            $fresh->update(['status' => OrderStatus::Batal, 'cancel_reason' => $reason, 'payment_status' => $paid ? PaymentStatus::PerluDikembalikan : $fresh->payment_status]);
            $this->loyalty->refund($fresh);
            $this->log($fresh, OrderStatus::Batal, $by, $reason);
        });
    }

    /**
     * Batas waktu membayar. Yang dibayar di kasir diberi waktu empat kali lebih lama karena orangnya masih di jalan,
     * dan yang terjadwal dihitung dari jam ambilnya.
     */
    public function payBefore(Order $order): CarbonImmutable
    {
        $atCashier = $order->payment_method === PaymentMethod::Kasir;
        $from = $atCashier && $order->scheduled_at ? $order->scheduled_at : $order->created_at;

        return CarbonImmutable::parse($from)->addMinutes($this->settings->int('unpaid_minutes') * ($atCashier ? 4 : 1));
    }

    /** Membatalkan pesanan yang lewat batas bayarnya. Dipanggil oleh cron dan setiap kali layar barista dibuka. */
    public function closeUnpaid(?Store $store = null): int
    {
        $late = Order::query()->where('status', OrderStatus::MenungguBayar)->when($store, fn ($q) => $q->where('store_id', $store->id))->get()
            ->filter(fn (Order $order) => $this->payBefore($order)->isPast());
        foreach ($late as $order) {
            $this->cancel($order, reason: 'Tidak dibayar sampai batas waktu');
        }

        return $late->count();
    }

    private function set(Order $order, OrderStatus $target, ?User $by): void
    {
        $now = CarbonImmutable::now();
        $order->update(['status' => $target, ...match ($target) {
            OrderStatus::Diterima => ['started_at' => null],
            OrderStatus::Diracik => ['started_at' => $order->started_at ?? $now, 'ready_at' => null],
            OrderStatus::Siap => ['ready_at' => $order->ready_at ?? $now, 'completed_at' => null],
            OrderStatus::Diantar => ['completed_at' => null],
            OrderStatus::Selesai => ['completed_at' => $now],
            default => [],
        }]);
        if ($target === OrderStatus::Selesai) {
            $this->loyalty->earn($order);
        }
        $this->log($order, $target, $by);
    }

    /** Kapan pesanan harus selesai diracik. Untuk yang diantar, waktu di jalan belum termasuk. */
    private function promise(Order $order, CarbonImmutable $now): CarbonImmutable
    {
        if ($order->scheduled_at) {
            return $order->scheduled_at->subMinutes($this->wait->ride($order->distance_km));
        }
        $hasFood = $order->items()->where('kind', '!=', 'minuman')->exists();
        [, $minutes] = $this->wait->range($this->wait->drinksAhead($order->store), $order->drink_count, $hasFood, $order->store->bar_count);

        return $now->addMinutes($minutes);
    }

    /** @param callable(Order): void $work */
    private function change(Order $order, callable $work): void
    {
        WriteTransaction::run(function () use ($order, $work) {
            $fresh = Order::query()->with('store')->lockForUpdate()->findOrFail($order->id);
            $work($fresh);
            $order->setRawAttributes($fresh->getAttributes(), true);
        });
    }

    private function log(Order $order, OrderStatus $status, ?User $by, ?string $note = null): void
    {
        $order->events()->create(['status' => $status, 'user_id' => $by?->id, 'note' => $note]);
        if ($by) {
            ActivityLog::record('pesanan.status', "{$order->label()}: {$status->label()}".($note ? " ({$note})" : ''), $order);
        }
    }

    private function refuse(Order $order): never
    {
        throw ValidationException::withMessages(['status' => "Pesanan {$order->label()} sudah berstatus {$order->status->label()}. Muat ulang halaman ini."]);
    }
}
