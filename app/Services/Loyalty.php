<?php

namespace App\Services;

use App\Models\Member;
use App\Models\Order;
use App\Support\Settings;

/** Kartu setia: setiap minuman yang dibayar menyalakan satu lampu. Semua menyala, dapat satu minuman gratis. */
class Loyalty
{
    public function __construct(private readonly Settings $settings) {}

    /** Dipanggil saat pesanan selesai. Aman dipanggil dua kali untuk pesanan yang sama. */
    public function earn(Order $order): void
    {
        $member = $order->member_id ? Member::query()->lockForUpdate()->find($order->member_id) : null;
        // Minuman yang didapat gratis tidak menyalakan lampu lagi.
        $drinks = $order->drink_count - ($order->reward_discount > 0 ? 1 : 0);
        if (! $member || $drinks < 1 || $member->stamps()->where('order_id', $order->id)->where('windows', '>', 0)->exists()) {
            return;
        }
        $size = max(1, $this->settings->int('card_windows'));
        $lit = $member->windows + $drinks;
        $rewards = intdiv($lit, $size);
        $member->update(['windows' => $lit % $size, 'rewards' => $member->rewards + $rewards, 'drinks' => $member->drinks + $drinks]);
        $member->stamps()->create(['order_id' => $order->id, 'windows' => $drinks, 'rewards' => $rewards, 'note' => "{$drinks} minuman"]);
    }

    /** Dipanggil saat pesanan yang memakai minuman gratis dibuat. */
    public function spend(Member $member, Order $order): void
    {
        $member->update(['rewards' => $member->rewards - 1]);
        $member->stamps()->create(['order_id' => $order->id, 'rewards' => -1, 'note' => 'Minuman gratis dipakai']);
    }

    /** Pesanan batal: hadiah yang sudah dipakai dikembalikan. */
    public function refund(Order $order): void
    {
        $member = $order->reward_discount > 0 && $order->member_id ? Member::query()->lockForUpdate()->find($order->member_id) : null;
        if ($member) {
            $member->update(['rewards' => $member->rewards + 1]);
            $member->stamps()->create(['order_id' => $order->id, 'rewards' => 1, 'note' => 'Minuman gratis dikembalikan']);
        }
    }

    /** Barista membatalkan tanda selesai: lampu yang terlanjur menyala dipadamkan. */
    public function revoke(Order $order): void
    {
        $member = $order->member_id ? Member::query()->lockForUpdate()->find($order->member_id) : null;
        $stamp = $member?->stamps()->where('order_id', $order->id)->where('windows', '>', 0)->first();
        if (! $stamp) {
            return;
        }
        $size = max(1, $this->settings->int('card_windows'));
        $lit = $member->rewards * $size + $member->windows - $stamp->windows;
        $member->update(['windows' => max(0, $lit) % $size, 'rewards' => intdiv(max(0, $lit), $size), 'drinks' => max(0, $member->drinks - $stamp->windows)]);
        $stamp->delete();
    }
}
