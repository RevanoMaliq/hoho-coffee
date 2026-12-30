<?php

namespace App\Services;

use App\Enums\OrderMethod;
use App\Models\Member;
use App\Models\Store;
use App\Models\Voucher;
use App\Support\Settings;
use App\Support\Surabaya;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** Menghitung keranjang di server. Angka dari peramban tidak pernah dipercaya. */
class Pricing
{
    public function __construct(private readonly Basket $basket, private readonly VoucherRules $vouchers, private readonly Settings $settings) {}

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array{area?: string|null, lat?: float|null, lng?: float|null}  $place
     */
    public function quote(Store $store, OrderMethod $method, array $items, ?Member $member = null, ?string $voucherCode = null, bool $useReward = false, array $place = [], ?CarbonInterface $at = null, bool $isGroup = false): Quote
    {
        ['lines' => $lines, 'problems' => $problems] = $this->basket->resolve($items, $store);
        $quote = new Quote($store, $method, $lines);
        $quote->problems = $problems;
        $quote->subtotal = (int) $lines->sum(fn (Line $line) => $line->subtotal());

        if ($useReward && $member && $member->rewards > 0 && $quote->drinks() > 0) {
            $dearest = (int) $lines->filter(fn (Line $line) => $line->product->isDrink())->max(fn (Line $line) => $line->unitPrice());
            $quote->rewardDiscount = min($dearest, $this->settings->int('reward_max'));
        }
        if ($method === OrderMethod::Antar) {
            $this->addDelivery($quote, $place);
        }
        if ($voucherCode) {
            $this->addVoucher($quote, $voucherCode, $member, $at ?? CarbonImmutable::now(), $isGroup);
        }

        return $quote;
    }

    /** Jarak dihitung lurus lalu ditambah 30 persen, mendekati jarak jalan di dalam kota. */
    public function distance(Store $store, array $place): ?float
    {
        $point = isset($place['lat'], $place['lng']) ? [(float) $place['lat'], (float) $place['lng']] : Surabaya::find($place['area'] ?? null);
        $straight = $point ? $store->distanceTo(...$point) : null;

        return $straight === null ? null : max(0.5, round($straight * 1.3, 1));
    }

    public function deliveryFee(float $distance): int
    {
        $extra = (int) ceil(max(0, $distance - $this->settings->int('delivery_base_km')));

        return $this->settings->int('delivery_base') + $extra * $this->settings->int('delivery_per_km');
    }

    private function addDelivery(Quote $quote, array $place): void
    {
        if (! $quote->store->has_delivery) {
            $quote->problems[] = ['message' => 'Gerai ini belum melayani antar.'];

            return;
        }
        $quote->distance = $this->distance($quote->store, $place);
        if ($quote->distance === null) {
            $quote->problems[] = ['message' => 'Pilih daerah tujuan dulu supaya ongkir bisa dihitung.'];

            return;
        }
        $quote->deliveryFee = $this->deliveryFee($quote->distance);
        if ($quote->distance > $this->settings->int('delivery_radius')) {
            $quote->problems[] = ['message' => 'Alamat ini sekitar '.angka($quote->distance, 1).' km dari gerai. Antar paling jauh '.$this->settings->int('delivery_radius').' km.'];
        }
        if ($quote->subtotal < $this->settings->int('delivery_min')) {
            $quote->problems[] = ['message' => 'Untuk diantar, belanja paling sedikit '.rupiah($this->settings->int('delivery_min')).'.'];
        }
    }

    private function addVoucher(Quote $quote, string $code, ?Member $member, CarbonInterface $at, bool $isGroup): void
    {
        $voucher = Voucher::query()->where('code', mb_strtoupper(trim($code)))->first();
        $quote->voucherProblem = $voucher ? $this->vouchers->problem($voucher, $quote, $member, $at, $isGroup) : 'Kode voucher ini tidak dikenal.';
        if ($voucher && $quote->voucherProblem === null) {
            $quote->voucher = $voucher;
            $quote->voucherDiscount = $this->vouchers->discount($voucher, $quote);
        }
    }
}
