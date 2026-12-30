<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Category;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductStop;
use App\Models\Store;
use App\Models\StoreClosure;
use App\Models\StoreHour;
use App\Models\Voucher;
use App\Support\Phone;
use App\Support\Settings;
use App\Support\Surabaya;

/** Semua yang dibutuhkan aplikasi pembeli dalam satu kiriman: gerai, menu, pilihan, voucher, dan aturan. */
class Catalog
{
    /** Aturan yang perlu diketahui peramban supaya total langsung terlihat tanpa bolak-balik ke server. */
    private const PUBLIC_SETTINGS = [
        'card_windows', 'reward_max', 'prep_minutes', 'drink_seconds', 'food_minutes', 'slot_minutes', 'days_ahead', 'delivery_radius', 'delivery_base',
        'delivery_base_km', 'delivery_per_km', 'delivery_min', 'delivery_minutes_per_km', 'unpaid_minutes', 'price_note',
    ];

    public function __construct(private readonly Settings $settings) {}

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return [
            'prototype' => (bool) config('hoho.prototype'),
            'instagram' => config('hoho.instagram'),
            'settings' => array_intersect_key($this->settings->all(), array_flip(self::PUBLIC_SETTINGS)),
            'stores' => $this->stores(),
            'categories' => Category::query()->orderBy('sort')->get()->map(fn (Category $c) => ['id' => $c->id, 'slug' => $c->slug, 'name' => $c->name])->all(),
            'products' => $this->products(),
            'groups' => $this->groups(),
            'vouchers' => Voucher::query()->running()->where('is_public', true)->get()->map(fn (Voucher $v) => $this->voucher($v))->all(),
            'announcements' => Announcement::query()->showing()->with('store')->get()->map(fn (Announcement $a) => ['id' => $a->id, 'store' => $a->store?->slug, 'message' => $a->message])->all(),
            'areas' => Surabaya::AREAS,
        ];
    }

    /** Aman ditanam di dalam <script>, karena tanda < ditulis sebagai kode. */
    public function json(): string
    {
        return json_encode($this->payload(), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /** @return list<array<string, mixed>> */
    private function stores(): array
    {
        $stops = ProductStop::query()->current()->get()->groupBy('store_id');
        $drinks = Order::query()->inQueue()->groupBy('store_id')->selectRaw('store_id, sum(drink_count) as jumlah')->toBase()->pluck('jumlah', 'store_id');
        $closures = StoreClosure::query()->where('date', '>=', now()->subDay()->toDateString())->orderBy('date')->orderBy('id')->get();

        return Store::query()->active()->with('hours')->withCount(['tables' => fn ($q) => $q->where('is_active', true)])->get()->map(fn (Store $s) => [
            'id' => $s->id, 'slug' => $s->slug, 'name' => $s->name, 'area' => $s->area, 'address' => $s->address, 'landmark' => $s->landmark,
            'phone' => $s->phone ? Phone::normalize($s->phone) : null, 'phoneText' => $s->phone ? Phone::display($s->phone) : null,
            'lat' => $s->latitude, 'lng' => $s->longitude, 'mapsUrl' => $s->maps_url, 'grabUrl' => $s->grabfood_url, 'gofoodUrl' => $s->gofood_url,
            'features' => $s->features ?? [], 'rating' => $s->rating ? ['value' => $s->rating, 'count' => $s->rating_count, 'source' => $s->rating_source] : null,
            'week' => collect(range(1, 7))->map(fn (int $day) => $this->minutes($s->hours->firstWhere('weekday', $day)))->all(),
            'hours' => $s->weeklyHours(),
            'closures' => $closures->filter(fn (StoreClosure $c) => $c->store_id === null || $c->store_id === $s->id)->map(fn (StoreClosure $c) => $c->date->toDateString())->values()->all(),
            'pausedUntil' => $s->isPaused() ? $s->paused_until->toIso8601String() : null,
            'bars' => $s->bar_count, 'drinksAhead' => (int) ($drinks[$s->id] ?? 0), 'delivery' => $s->has_delivery, 'dineIn' => $s->has_tables, 'tables' => $s->tables_count,
            'stops' => ($stops[$s->id] ?? collect())->pluck('product_id')->values()->all(), 'note' => $s->data_note,
        ])->all();
    }

    /** @return array{0: int, 1: int}|null menit sejak tengah malam. Lebih dari 1440 berarti lewat tengah malam. */
    private function minutes(?StoreHour $hour): ?array
    {
        if (! $hour || $hour->is_closed || ! $hour->opens_at || ! $hour->closes_at) {
            return null;
        }
        $read = fn (string $time) => (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
        [$opens, $closes] = [$read($hour->opens_at), $read($hour->closes_at)];

        return [$opens, $closes <= $opens ? $closes + 1440 : $closes];
    }

    /** @return list<array<string, mixed>> */
    private function products(): array
    {
        return Product::query()->active()->with('optionGroups')->get()->map(fn (Product $p) => [
            'id' => $p->id, 'slug' => $p->slug, 'name' => $p->name, 'description' => $p->description, 'price' => $p->price, 'priceSource' => $p->price_source,
            'category' => $p->category_id, 'kind' => $p->kind, 'art' => $p->art, 'photo' => $p->photoUrl(), 'tags' => $p->tags ?? [], 'taste' => $p->taste,
            'contains' => $p->contains ?? [], 'note' => $p->note, 'favorite' => $p->is_favorite, 'groups' => $p->optionGroups->modelKeys(),
        ])->all();
    }

    /** @return list<array<string, mixed>> */
    private function groups(): array
    {
        return OptionGroup::query()->with('options')->orderBy('sort')->orderBy('id')->get()->map(fn (OptionGroup $g) => [
            'id' => $g->id, 'slug' => $g->slug, 'name' => $g->name, 'hint' => $g->hint, 'multiple' => $g->is_multiple,
            'options' => $g->options->where('is_active', true)->map(fn (Option $o) => ['id' => $o->id, 'name' => $o->name, 'price' => $o->price, 'effect' => $o->effect, 'default' => $o->is_default])->values()->all(),
        ])->all();
    }

    /** @return array<string, mixed> */
    public function voucher(Voucher $v): array
    {
        return [
            'code' => $v->code, 'name' => $v->name, 'description' => $v->description, 'kind' => $v->kind, 'amount' => $v->amount, 'maxDiscount' => $v->max_discount,
            'minSubtotal' => $v->min_subtotal, 'minDrinks' => $v->min_drinks, 'methods' => $v->methods ?: null, 'endsOn' => $v->ends_on?->toDateString(),
            'fromTime' => $v->from_time ? substr($v->from_time, 0, 5) : null, 'toTime' => $v->to_time ? substr($v->to_time, 0, 5) : null,
            'perMember' => $v->per_member, 'firstOrder' => $v->is_first_order, 'group' => $v->is_group,
        ];
    }
}
