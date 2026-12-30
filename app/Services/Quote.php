<?php

namespace App\Services;

use App\Enums\OrderMethod;
use App\Models\Store;
use App\Models\Voucher;
use Illuminate\Support\Collection;

/** Hasil hitungan satu keranjang. */
final class Quote
{
    /** @var list<array{line?: int, product?: string|null, message: string}> hal yang membuat pesanan belum bisa dikirim */
    public array $problems = [];

    public int $subtotal = 0;

    public int $rewardDiscount = 0;

    public int $voucherDiscount = 0;

    public int $deliveryFee = 0;

    public ?float $distance = null;

    public ?Voucher $voucher = null;

    /** Alasan voucher tidak bisa dipakai. Tidak menghalangi pesanan. */
    public ?string $voucherProblem = null;

    /** @param Collection<int, Line> $lines */
    public function __construct(public readonly Store $store, public readonly OrderMethod $method, public readonly Collection $lines) {}

    public function total(): int
    {
        return $this->subtotal - $this->rewardDiscount - $this->voucherDiscount + $this->deliveryFee;
    }

    public function drinks(): int
    {
        return (int) $this->lines->sum(fn (Line $line) => $line->drinks());
    }

    public function items(): int
    {
        return (int) $this->lines->sum('quantity');
    }

    public function hasFood(): bool
    {
        return $this->lines->contains(fn (Line $line) => ! $line->product->isDrink());
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'subtotal' => $this->subtotal, 'rewardDiscount' => $this->rewardDiscount, 'voucherDiscount' => $this->voucherDiscount, 'deliveryFee' => $this->deliveryFee,
            'total' => $this->total(), 'distance' => $this->distance, 'voucherProblem' => $this->voucherProblem, 'problems' => $this->problems,
        ];
    }
}
