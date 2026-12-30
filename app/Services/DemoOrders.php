<?php

namespace App\Services;

use App\Enums\OrderMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Member;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\Voucher;
use App\Support\WriteTransaction;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pesanan contoh supaya panel tidak kosong saat dicoba. Semuanya buatan komputer:
 * nomor teleponnya tidak aktif dan is_demo = true. Hapus dengan: php artisan toko:hapus-contoh
 */
class DemoOrders
{
    /** Awalan nomor yang tidak pernah dipakai orang, jadi pesanan buatan ini bisa dikenali lagi. */
    private const PHONE = '62800000';

    private const NAMES = ['Ayu', 'Bima', 'Citra', 'Dimas', 'Eka', 'Farah', 'Gilang', 'Hana', 'Intan', 'Joko', 'Kirana', 'Lukman', 'Maya', 'Nanda', 'Oki', 'Putri', 'Raka', 'Sari', 'Tio', 'Vina', 'Wahyu', 'Yusuf', 'Zahra', 'Bagas', 'Dewi', 'Fajar', 'Nisa', 'Rizki', 'Salsa', 'Tara'];

    /** Seberapa sering tiap menu muncul. Angka buatan, bukan data penjualan. */
    private const WEIGHTS = ['aren-latte' => 16, 'spanish-latte' => 13, 'matcha-milk' => 11, 'americano' => 10, 'pandan-latte' => 9, 'coffee-latte' => 8, 'flotho' => 8, 'suki-bowl' => 8, 'siomay-mentai' => 7, 'lychee-tea' => 6, 'berry-lemonade' => 6, 'hotabak' => 6, 'ice-chocolate' => 5, 'roti-panggang' => 5];

    /** Ramainya tiap jam, dari pukul 10 sampai 23. */
    private const HOURS = [10 => 2, 11 => 4, 12 => 8, 13 => 7, 14 => 3, 15 => 4, 16 => 6, 17 => 7, 18 => 6, 19 => 10, 20 => 12, 21 => 9, 22 => 5, 23 => 2];

    private const MEMBERS = 180;

    /** Setelah selama ini, antrean dan angka hari ini dibuat ulang saat panel dibuka. */
    private const FRESH_MINUTES = 40;

    private const STAMP = 'pesanan-contoh-dibuat';

    /** @var Collection<int, Product> */
    private Collection $products;

    /** @var Collection<string, Voucher> */
    private Collection $vouchers;

    /** @var array<int, true> pelanggan yang sudah pernah memesan */
    private array $seen = [];

    private int $nextId = 1;

    /** @var array<string, list<array<string, mixed>>> */
    private array $rows = ['orders' => [], 'order_items' => [], 'order_events' => [], 'feedback' => []];

    /** @return Builder<Order> pesanan buatan, tanpa pesanan percobaan yang diketik sendiri */
    public static function orders(): Builder
    {
        return Order::query()->where('is_demo', true)->where('customer_phone', 'like', self::PHONE.'%');
    }

    /** Membuat semuanya dari awal: riwayat sampai sekarang, lalu antrean di gerai yang sedang buka. */
    public function rebuild(): void
    {
        Cache::forever(self::STAMP, now()->timestamp);
        $this->clear();
        $this->history();
        Store::query()->active()->with('hours')->get()->filter(fn (Store $store) => $store->takesOrdersNow())->each(fn (Store $store) => $this->queue($store, $this->crowd()));
    }

    /**
     * Dipanggil saat ringkasan atau papan dibuka, supaya prototipe yang berhari-hari menyala tidak menampilkan antrean basi.
     * Kalau pemilik sudah menghapus data contohnya, tidak ada yang dibuat lagi.
     */
    public function keepFresh(): void
    {
        if (! config('hoho.prototype') || (int) Cache::get(self::STAMP) > now()->subMinutes(self::FRESH_MINUTES)->timestamp || ! self::orders()->exists()) {
            return;
        }
        Cache::lock(self::STAMP.'-kunci', 60)->get(fn () => $this->rebuild());
    }

    /** Riwayat beberapa minggu ke belakang sampai sejam yang lalu. */
    private function history(int $days = 62): void
    {
        mt_srand(72);
        $this->prepare();
        $now = CarbonImmutable::now();
        $volume = ['tunjungan' => 17, 'g-walk' => 14, 'ptc' => 8];
        $stores = Store::query()->active()->with('hours')->get();
        $members = $this->members($days, $stores);
        // Hari demi hari, supaya "pesanan pertama" seorang pelanggan benar-benar yang paling awal.
        for ($back = $days; $back >= 0; $back--) {
            $day = $now->startOfDay()->subDays($back);
            $there = array_filter($members, fn (array $m) => $m['from'] >= $back && $m['until'] <= $back);
            foreach ($stores as $store) {
                $hours = $store->hoursOn($day);
                if (! $hours) {
                    continue;
                }
                $weights = array_map(fn (array $m) => $m['weight'] * ($m['store'] === $store->id ? 8 : 1), $there);
                $busy = [5 => 1.25, 6 => 1.55, 7 => 1.45][$day->dayOfWeekIso] ?? 1;
                $count = (int) round(($volume[$store->slug] ?? 10) * $busy * (0.88 + mt_rand(0, 24) / 100) * (1 + ($days - $back) / $days * 0.3));
                $times = [];
                for ($i = 0; $i < $count; $i++) {
                    $times[] = $day->setTime($this->pick(self::HOURS), mt_rand(0, 59), mt_rand(0, 59));
                }
                sort($times);
                $times = array_filter($times, fn (CarbonImmutable $at) => $at->gte($hours[0]) && $at->lte($hours[1]->subMinutes(20)) && $at->lte($now->subHour()));
                // Antrean yang berjalan ikut terhitung penjualan hari ini, jadi riwayatnya dikurangi supaya jumlahnya mirip hari yang sama di minggu lalu.
                $keep = $back === 0 ? max(0, $this->usual($store, $now) - $this->crowd() + 1) : count($times);
                while (count($times) > $keep) {
                    array_splice($times, mt_rand(0, count($times) - 1), 1);
                }
                $number = 0;
                foreach ($times as $at) {
                    $member = $weights && mt_rand(1, 100) <= 58 ? $members[$this->pick($weights)] : null;
                    $this->order($store, $at, ++$number, mt_rand(1, 28) === 1 ? OrderStatus::Batal : OrderStatus::Selesai, $member);
                }
            }
        }
        $this->flush();
        $this->finishMembers();
    }

    /** Rata-rata pesanan gerai ini sampai jam yang sama, di hari yang sama empat minggu terakhir. */
    private function usual(Store $store, CarbonImmutable $now): int
    {
        $count = 0;
        foreach (range(1, 4) as $weeks) {
            $then = $now->subWeeks($weeks);
            $count += count(array_filter($this->rows['orders'], fn (array $row) => $row['store_id'] === $store->id && $row['day'] === $then->toDateString()
                && $row['created_at'] <= $then->toDateTimeString() && $row['status'] === OrderStatus::Selesai->value));
        }

        return (int) ceil($count / 4);
    }

    /** Panjang antrean yang wajar untuk jam ini, supaya angka hari ini tidak melonjak saat jam sepi. */
    private function crowd(): int
    {
        return match (true) {
            (self::HOURS[now()->hour] ?? 0) >= 9 => 7, (self::HOURS[now()->hour] ?? 0) >= 6 => 5, default => 4
        };
    }

    /** Antrean yang sedang berjalan sekarang, dari belum dibayar sampai siap. Antrean contoh yang lama ditutup dulu. */
    public function queue(Store $store, int $length = 7): int
    {
        return WriteTransaction::run(function () use ($store, $length) {
            $this->prepare();
            $now = CarbonImmutable::now();
            self::orders()->where('store_id', $store->id)->open()->update(['status' => OrderStatus::Selesai, 'payment_status' => PaymentStatus::Lunas, 'completed_at' => $now, 'paid_at' => $now]);
            $day = $store->businessDay($now);
            $number = (int) Order::query()->where('store_id', $store->id)->where('day', $day->toDateString())->max('number');
            $plan = [[12, OrderStatus::Siap], [9, OrderStatus::Diracik], [2, OrderStatus::Diterima], [1, OrderStatus::MenungguBayar], [5, OrderStatus::Diterima], [7, OrderStatus::Diracik], [3, OrderStatus::Diterima]];
            $plan = collect($plan)->take($length)->sortByDesc(0)->values()->all();
            foreach ($plan as [$minutesAgo, $status]) {
                $this->order($store, $now->subMinutes($minutesAgo)->subSeconds(mt_rand(0, 40)), ++$number, $status, day: $day);
            }
            $this->flush();

            return count($plan);
        });
    }

    public function clear(): int
    {
        Member::query()->where('is_demo', true)->where('phone', 'like', self::PHONE.'%')->delete();

        return self::orders()->delete();
    }

    private function prepare(): void
    {
        $this->products = Product::query()->active()->with('optionGroups.options.group')->get()->keyBy('slug');
        $this->vouchers = Voucher::query()->running()->get()->keyBy('code');
        $this->seen = [];
        $this->nextId = (int) Order::query()->max('id') + 1;
        $this->rows = array_map(fn () => [], $this->rows);
    }

    /**
     * Pelanggan buatan: sedikit yang sangat sering datang, kebanyakan sesekali, dan sekitar seperlima sudah berhenti.
     * "from" dan "until" dihitung dalam hari ke belakang.
     *
     * @param  Collection<int, Store>  $stores
     * @return array<int, array{id: int, name: string, phone: string, store: int, weight: int, from: int, until: int}>
     */
    private function members(int $days, Collection $stores): array
    {
        $members = [];
        $id = (int) Member::query()->max('id');
        for ($i = 0; $i < self::MEMBERS; $i++) {
            $members[++$id] = [
                'id' => $id, 'name' => self::NAMES[$i % count(self::NAMES)].' '.chr(mt_rand(65, 90)).'.', 'phone' => self::PHONE.sprintf('%05d', 90000 + $i),
                'store' => $stores[mt_rand(0, $stores->count() - 1)]->id, 'weight' => $this->pick([12 => 8, 4 => 30, 1 => 62]),
                'from' => mt_rand(1, 100) <= 55 ? $days : mt_rand(1, $days), 'until' => mt_rand(1, 100) <= 22 ? mt_rand(23, 40) : 0,
            ];
        }
        DB::table('members')->insert(array_map(fn (array $m) => [
            'id' => $m['id'], 'key_hash' => Member::hashKey(Str::random(40)), 'name' => $m['name'], 'phone' => $m['phone'], 'is_demo' => true, 'created_at' => now(), 'updated_at' => now(),
        ], array_values($members)));

        return $members;
    }

    /** Pelanggan tercatat sejak pesanan pertamanya, dan kartunya dihitung dari pesanannya. */
    private function finishMembers(): void
    {
        $orders = self::orders()->whereNotNull('member_id')->toBase()->groupBy('member_id')
            ->selectRaw('member_id, min(created_at) as first, sum(case when status = ? then drink_count else 0 end) as drinks', [OrderStatus::Selesai->value])->get();
        WriteTransaction::run(function () use ($orders) {
            foreach ($orders as $row) {
                $drinks = (int) $row->drinks;
                Member::query()->whereKey($row->member_id)->update(['created_at' => $row->first, 'drinks' => $drinks, 'windows' => $drinks % 8, 'rewards' => $drinks >= 8 && $row->member_id % 3 === 0 ? 1 : 0]);
            }
            Member::query()->where('is_demo', true)->where('phone', 'like', self::PHONE.'%')->whereDoesntHave('orders')->delete();
        });
    }

    /** Voucher contoh yang masuk akal untuk pesanan ini. */
    private function voucher(CarbonImmutable $at, int $subtotal, OrderMethod $method, bool $isFirst): ?Voucher
    {
        $code = match (true) {
            $isFirst && $subtotal >= 30000 => 'KENALAN',
            $at->hour >= 14 && $at->hour < 17 && $subtotal >= 25000 && mt_rand(1, 100) <= 55 => 'SOREADEM',
            $method === OrderMethod::Antar && $subtotal >= 50000 && mt_rand(1, 100) <= 50 => 'ANTARGRATIS',
            default => null,
        };

        return $code ? $this->vouchers->get($code) : null;
    }

    /** @param array{id: int, name: string, phone: string}|null $member */
    private function order(Store $store, CarbonImmutable $at, int $number, OrderStatus $status, ?array $member = null, ?CarbonImmutable $day = null): void
    {
        $id = $this->nextId++;
        $method = match (true) {
            mt_rand(1, 100) <= 14 => OrderMethod::Antar,
            $store->has_tables && mt_rand(1, 100) <= 38 => OrderMethod::Meja,
            default => OrderMethod::Ambil,
        };
        $payment = $method !== OrderMethod::Antar && mt_rand(1, 100) <= 17 ? PaymentMethod::Kasir : PaymentMethod::Qris;
        if ($status === OrderStatus::MenungguBayar) {
            [$method, $payment] = [OrderMethod::Ambil, PaymentMethod::Kasir];
        }

        $items = $this->items($id, $status);
        $subtotal = array_sum(array_map(fn (array $row) => $row['price'] * $row['quantity'], $items));
        $drinks = array_sum(array_map(fn (array $row) => $row['kind'] === 'minuman' ? $row['quantity'] : 0, $items));
        $fee = $method === OrderMethod::Antar ? 8000 + mt_rand(0, 4) * 2500 : 0;
        $voucher = $member && $payment === PaymentMethod::Qris ? $this->voucher($at, $subtotal, $method, ! isset($this->seen[$member['id']])) : null;
        $discount = ! $voucher ? 0 : min($voucher->max_discount ?? PHP_INT_MAX, $voucher->kind === 'persen' ? intdiv($subtotal * $voucher->amount, 100) : $voucher->amount);
        if ($member) {
            $this->seen[$member['id']] = true;
        }
        $paid = $status !== OrderStatus::MenungguBayar && $status !== OrderStatus::Batal;
        $ready = $at->addMinutes(4 + $drinks * 2 + mt_rand(0, 5));
        $reached = fn (OrderStatus $step) => $paid && array_search($step, OrderStatus::steps(OrderMethod::Antar), true) <= array_search($status, OrderStatus::steps(OrderMethod::Antar), true);
        $time = fn (bool $yes, CarbonImmutable $when) => $yes ? $when->min(now())->toDateTimeString() : null;

        $this->rows['orders'][] = [
            'id' => $id, 'token' => Order::newToken(), 'store_id' => $store->id, 'day' => ($day ?? $store->businessDay($at))->toDateString(), 'number' => $number,
            'store_table_id' => null, 'table_name' => $method === OrderMethod::Meja ? (string) mt_rand(1, 10) : null, 'member_id' => $member['id'] ?? null,
            'status' => $status->value, 'method' => $method->value, 'channel' => $payment === PaymentMethod::Kasir && mt_rand(0, 1) ? 'kasir' : ($method === OrderMethod::Meja ? 'meja' : 'web'),
            'customer_name' => $member['name'] ?? self::NAMES[mt_rand(0, count(self::NAMES) - 1)], 'customer_phone' => $member['phone'] ?? self::PHONE.sprintf('%05d', $id % 90000),
            'address' => $method === OrderMethod::Antar ? 'Alamat contoh nomor '.mt_rand(1, 90) : null, 'area' => $method === OrderMethod::Antar ? 'Genteng' : null, 'distance_km' => $method === OrderMethod::Antar ? mt_rand(10, 60) / 10 : null,
            'promised_at' => $paid ? $at->addMinutes(8 + $drinks * 2)->toDateTimeString() : null,
            'subtotal' => $subtotal, 'voucher_id' => $voucher?->id, 'voucher_code' => $voucher?->code, 'voucher_discount' => $discount, 'delivery_fee' => $fee, 'total' => $subtotal - $discount + $fee, 'payment_method' => $payment->value,
            'payment_status' => $paid ? PaymentStatus::Lunas->value : PaymentStatus::Belum->value,
            'item_count' => array_sum(array_column($items, 'quantity')), 'drink_count' => $drinks, 'is_demo' => true,
            'cancel_reason' => $status === OrderStatus::Batal ? 'Tidak dibayar sampai batas waktu' : null,
            'paid_at' => $time($paid, $at->addMinute()), 'started_at' => $time($reached(OrderStatus::Diracik), $at->addMinutes(2)), 'ready_at' => $time($reached(OrderStatus::Siap), $ready),
            'completed_at' => $time($status === OrderStatus::Selesai, $ready->addMinutes(3)), 'created_at' => $at->toDateTimeString(), 'updated_at' => $at->toDateTimeString(),
        ];
        array_push($this->rows['order_items'], ...$items);
        $this->rows['order_events'][] = ['order_id' => $id, 'status' => OrderStatus::MenungguBayar->value, 'created_at' => $at->toDateTimeString()];
        if ($status !== OrderStatus::MenungguBayar) {
            $this->rows['order_events'][] = ['order_id' => $id, 'status' => $status->value, 'created_at' => $at->addMinutes(2)->min(now())->toDateTimeString()];
        }
        if ($status === OrderStatus::Selesai && mt_rand(1, 6) === 1) {
            $score = $this->pick([3 => 72, 2 => 21, 1 => 7]);
            $this->rows['feedback'][] = [
                'order_id' => $id, 'store_id' => $store->id, 'score' => $score, 'tags' => json_encode([['rasa', 'cepat', 'ramah', 'tempat', 'kemasan', 'aplikasi'][mt_rand(0, 5)]]),
                'message' => mt_rand(1, 4) === 1 ? 'Contoh pendapat pembeli untuk melihat tampilannya.' : null, 'created_at' => $at->addHour()->toDateTimeString(), 'updated_at' => $at->addHour()->toDateTimeString(),
            ];
        }
    }

    /** @return list<array<string, mixed>> */
    private function items(int $orderId, OrderStatus $status): array
    {
        $rows = [];
        foreach (range(1, $this->pick([1 => 42, 2 => 36, 3 => 16, 4 => 6])) as $n) {
            $slug = mt_rand(1, 100) <= 80 ? $this->pick(self::WEIGHTS) : $this->products->keys()[mt_rand(0, $this->products->count() - 1)];
            $product = $this->products->get($slug) ?? $this->products->first();
            $options = [];
            foreach ($product->optionGroups as $group) {
                $choices = $group->options->values();
                if ($group->is_multiple) {
                    if (mt_rand(1, 100) <= 16) {
                        $options[] = $choices[mt_rand(0, $choices->count() - 1)];
                    }
                } elseif ($choices->isNotEmpty()) {
                    $options[] = mt_rand(1, 100) <= 66 ? ($choices->firstWhere('is_default', true) ?? $choices[0]) : $choices[mt_rand(0, $choices->count() - 1)];
                }
            }
            $options = Basket::withoutIceWhenHot($options);
            $strawless = $product->isDrink() && mt_rand(1, 22) === 1 && ! collect($options)->contains('effect', 'panas');
            $line = new Line($product, mt_rand(1, 100) <= 82 ? 1 : 2, $options);
            $row = $line->toOrderItem();
            $rows[] = [...$row, 'order_id' => $orderId, 'options' => json_encode($row['options']), 'note' => $strawless ? 'Sedotannya dipisah ya' : null, 'done_at' => $status === OrderStatus::Diracik && $n === 1 ? now()->toDateTimeString() : null];
        }

        return $rows;
    }

    private function flush(): void
    {
        DB::transaction(function () {
            foreach ($this->rows as $table => $rows) {
                foreach (array_chunk($rows, 200) as $chunk) {
                    DB::table($table)->insert($chunk);
                }
            }
        });
        $this->rows = array_map(fn () => [], $this->rows);
    }

    /**
     * @template T of array-key
     *
     * @param  array<T, int>  $weights
     * @return T
     */
    private function pick(array $weights): int|string
    {
        $roll = mt_rand(1, array_sum($weights));
        foreach ($weights as $key => $weight) {
            if (($roll -= $weight) <= 0) {
                return $key;
            }
        }

        return array_key_first($weights);
    }
}
