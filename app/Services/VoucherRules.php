<?php

namespace App\Services;

use App\Enums\OrderMethod;
use App\Models\Member;
use App\Models\Voucher;
use Carbon\CarbonInterface;

/** Syarat dan besar potongan voucher. Aturan yang sama ada di resources/app/lib/pricing.ts supaya totalnya langsung terlihat. */
class VoucherRules
{
    /** Alasan voucher belum bisa dipakai, atau null bila bisa. */
    public function problem(Voucher $voucher, Quote $quote, ?Member $member, CarbonInterface $at, bool $isGroup = false): ?string
    {
        $day = $at->toDateString();
        // Dibandingkan per menit, sama seperti di ponsel: pukul 17.00 lewat 30 detik masih pukul 17.00.
        $time = $at->format('H:i');
        if (! $voucher->is_active || ($voucher->starts_on && $voucher->starts_on->toDateString() > $day) || ($voucher->ends_on && $voucher->ends_on->toDateString() < $day)) {
            return 'Voucher ini sudah tidak berlaku.';
        }
        if ($voucher->from_time && $voucher->to_time && ($time < substr($voucher->from_time, 0, 5) || $time > substr($voucher->to_time, 0, 5))) {
            return 'Berlaku pukul '.jam($voucher->from_time).' sampai '.jam($voucher->to_time).'.';
        }
        if ($voucher->methods && ! in_array($quote->method->value, $voucher->methods, true)) {
            return 'Berlaku untuk '.collect($voucher->methods)->map(fn ($m) => mb_strtolower(OrderMethod::from($m)->label()))->implode(' atau ').'.';
        }
        if ($voucher->is_group && ! $isGroup) {
            return 'Berlaku untuk pesan bareng.';
        }
        if ($quote->subtotal < $voucher->min_subtotal) {
            return 'Belanja '.rupiah($voucher->min_subtotal - $quote->subtotal).' lagi untuk memakai voucher ini.';
        }
        if ($quote->drinks() < $voucher->min_drinks) {
            return 'Tambah '.($voucher->min_drinks - $quote->drinks()).' minuman lagi untuk memakai voucher ini.';
        }
        if ($voucher->is_first_order && $member?->hasOrdered()) {
            return 'Hanya untuk pesanan pertama.';
        }
        if ($voucher->per_member && $member?->exists && $voucher->usedCount($member) >= $voucher->per_member) {
            return 'Voucher ini sudah pernah kamu pakai.';
        }
        if ($voucher->quota && $voucher->usedCount() >= $voucher->quota) {
            return 'Kuota voucher ini sudah habis.';
        }

        return null;
    }

    public function discount(Voucher $voucher, Quote $quote): int
    {
        $base = $quote->subtotal - $quote->rewardDiscount;
        $amount = match ($voucher->kind) {
            'persen' => intdiv($base * $voucher->amount, 100),
            'ongkir' => min($voucher->amount, $quote->deliveryFee),
            default => $voucher->amount,
        };
        if ($voucher->max_discount) {
            $amount = min($amount, $voucher->max_discount);
        }

        return $voucher->kind === 'ongkir' ? $amount : min($amount, $base);
    }
}
