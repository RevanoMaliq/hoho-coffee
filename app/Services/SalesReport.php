<?php

namespace App\Services;

use App\Enums\OrderMethod;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Store;
use App\Support\OptionText;
use App\Support\Period;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Angka penjualan menurut hari kerja gerai. Yang dihitung hanya pesanan yang sudah dibayar dan tidak dibatalkan.
 * "Penjualan" adalah nilai menu setelah potongan, tanpa ongkir.
 */
class SalesReport
{
    private const SALES = 'subtotal - reward_discount - voucher_discount';

    public function __construct(private readonly Settings $settings) {}

    /** @return array{orders: int, sales: int, average: int, drinks: int, delivery: int, discounts: int, cancelled: int} */
    public function totals(Period $period, ?int $storeId): array
    {
        $row = $this->sold($period, $storeId)->toBase()
            ->selectRaw('count(*) as orders, sum('.self::SALES.') as sales, sum(drink_count) as drinks, sum(delivery_fee) as delivery, sum(reward_discount + voucher_discount) as discounts')->first();
        $orders = (int) $row->orders;

        return [
            'orders' => $orders, 'sales' => (int) $row->sales, 'average' => $orders ? intdiv((int) $row->sales, $orders) : 0,
            'drinks' => (int) $row->drinks, 'delivery' => (int) $row->delivery, 'discounts' => (int) $row->discounts,
            'cancelled' => $this->orders($period, $storeId)->where('status', OrderStatus::Batal)->count(),
        ];
    }

    /**
     * Hari kerja terakhir yang sudah dimulai, dibandingkan rata-rata empat minggu terakhir pada hari dan jam yang sama.
     * Sebelum gerai buka yang dilihat masih hari kerja sebelumnya, supaya pagi hari pemilik tidak disambut angka nol.
     *
     * Pembandingnya kosong kalau biasanya jam segini baru ada sedikit pesanan, karena persennya menyesatkan.
     *
     * @return array{orders: int, sales: int, usual: int|null, weekday: string, title: string, running: bool}
     */
    public function today(?int $storeId): array
    {
        $now = CarbonImmutable::now();
        [$day, $running] = $this->workday($now, $storeId);
        $read = fn (int $weeks) => Order::query()->sold()->when($storeId, fn ($q) => $q->where('store_id', $storeId))
            ->where('day', $day->subWeeks($weeks)->toDateString())->where('created_at', '<=', $now->subWeeks($weeks))->toBase()
            ->selectRaw('count(*) as orders, sum('.self::SALES.') as sales')->first();
        $today = $read(0);
        $before = collect(range(1, 4))->map($read)->filter(fn ($row) => $row->orders > 0);
        $weekday = tanggal($day, 'dddd');

        return [
            'orders' => (int) $today->orders, 'sales' => (int) $today->sales, 'usual' => $before->avg('orders') < 12 ? null : (int) round($before->avg('sales')),
            'weekday' => $weekday, 'title' => $running ? "{$weekday} ini" : ($day->isYesterday() ? "{$weekday} kemarin" : tanggal($day, 'dddd, D MMMM')), 'running' => $running,
        ];
    }

    /** @return array{0: CarbonImmutable, 1: bool} Harinya, dan apakah masih berjalan. */
    private function workday(CarbonImmutable $now, ?int $storeId): array
    {
        $stores = Store::query()->active()->with('hours')->when($storeId, fn ($q) => $q->whereKey($storeId))->get();
        for ($i = 0; $i <= 14; $i++) {
            $day = $now->subDays($i)->startOfDay();
            $started = $stores->map(fn (Store $store) => $store->hoursOn($day))->filter(fn (?array $hours) => $hours && $hours[0]->lte($now));
            if ($started->isNotEmpty()) {
                return [$day, $day->isSameDay($now) || $started->contains(fn (array $hours) => $hours[1]->gt($now))];
            }
        }

        return [$now->startOfDay(), true];
    }

    /** @return list<array{date: string, orders: int, sales: int}> */
    public function daily(Period $period, ?int $storeId): array
    {
        $rows = $this->sold($period, $storeId)->toBase()->selectRaw('day, count(*) as orders, sum('.self::SALES.') as sales')->groupBy('day')->get()->keyBy(fn ($row) => substr($row->day, 0, 10));
        $days = [];
        for ($day = $period->from; $day->lte($period->to); $day = $day->addDay()) {
            $row = $rows->get($day->toDateString());
            $days[] = ['date' => $day->toDateString(), 'orders' => (int) ($row->orders ?? 0), 'sales' => (int) ($row->sales ?? 0)];
        }

        return $days;
    }

    /**
     * Rentang panjang digabung per minggu atau per bulan, supaya batang grafiknya tetap bisa dibaca.
     *
     * @param  list<array{date: string, orders: int, sales: int}>  $days
     * @return array{unit: string, bars: list<array{label: string, full: string, value: int, extra: int}>}
     */
    public function bars(array $days): array
    {
        $count = count($days);
        $unit = $count <= 45 ? 'hari' : ($count <= 190 ? 'minggu' : 'bulan');
        $bars = collect($days)->groupBy(fn (array $d) => match ($unit) {
            'hari' => $d['date'],
            'minggu' => CarbonImmutable::parse($d['date'])->startOfWeek()->toDateString(),
            'bulan' => substr($d['date'], 0, 7),
        })->map(function (Collection $group) use ($unit, $count) {
            [$first, $last] = [$group->first()['date'], $group->last()['date']];

            return [
                'label' => match (true) {
                    $unit === 'bulan' => tanggal($first, 'MMM'),
                    $count <= 14 => tanggal($first, 'ddd D'),
                    default => tanggal($first, 'D MMM'),
                },
                'full' => match ($unit) {
                    'hari' => tanggal($first, 'dddd, D MMMM'),
                    'minggu' => tanggal($first, 'D MMMM').' sampai '.tanggal($last, 'D MMMM'),
                    'bulan' => tanggal($first, 'MMMM YYYY'),
                },
                'value' => $group->sum('sales'), 'extra' => $group->sum('orders'),
            ];
        })->values()->all();

        return ['unit' => $unit, 'bars' => $bars];
    }

    /**
     * Rata-rata jumlah pesanan tiap jam pada tiap hari, untuk melihat kapan gerai ramai dan sepi.
     *
     * @return array{hours: list<int>, rows: array<int, array<int, float>>, max: float}
     */
    public function week(Period $period, ?int $storeId): array
    {
        $rows = $this->sold($period, $storeId)->toBase()->selectRaw('day, substr(created_at, 12, 2) as hour, count(*) as orders')->groupByRaw('day, substr(created_at, 12, 2)')->get();
        $sum = [];
        foreach ($rows as $row) {
            $weekday = CarbonImmutable::parse($row->day)->dayOfWeekIso;
            $sum[$weekday][(int) $row->hour] = ($sum[$weekday][(int) $row->hour] ?? 0) + (int) $row->orders;
        }
        $times = [];
        for ($day = $period->from; $day->lte($period->to); $day = $day->addDay()) {
            $times[$day->dayOfWeekIso] = ($times[$day->dayOfWeekIso] ?? 0) + 1;
        }
        // Jam setelah tengah malam milik hari kerja sebelumnya, jadi ditaruh di ujung kanan.
        $order = fn (int $hour) => $hour < 5 ? $hour + 24 : $hour;
        $seen = collect($rows)->map(fn ($row) => $order((int) $row->hour));
        $hours = $seen->isEmpty() ? [] : array_map(fn (int $h) => $h % 24, range($seen->min(), $seen->max()));
        $grid = [];
        foreach (array_keys(Store::WEEKDAYS) as $weekday) {
            foreach ($hours as $hour) {
                $grid[$weekday][$hour] = round(($sum[$weekday][$hour] ?? 0) / max(1, $times[$weekday] ?? 1), 1);
            }
        }

        return ['hours' => $hours, 'rows' => $grid, 'max' => $hours ? max(array_map('max', $grid)) : 0.0];
    }

    /** @return Collection<int, object{name: string, art: string|null, kind: string, quantity: int, sales: int}> */
    public function products(Period $period, ?int $storeId, int $limit = 10): Collection
    {
        return $this->items($period, $storeId)->toBase()
            ->selectRaw('name, max(art) as art, max(kind) as kind, sum(quantity) as quantity, sum(quantity * price) as sales')
            ->groupBy('name')->orderByDesc('quantity')->orderBy('name')->limit($limit)->get();
    }

    /** @return Collection<int, object{name: string, orders: int, sales: int}> */
    public function byStore(Period $period): Collection
    {
        $names = Store::query()->pluck('name', 'id');

        return $this->sold($period, null)->toBase()->selectRaw('store_id, count(*) as orders, sum('.self::SALES.') as sales')->groupBy('store_id')->orderByDesc('sales')->get()
            ->each(fn ($row) => $row->name = $names[$row->store_id] ?? 'Gerai lama');
    }

    /** @return array<string, int> cara menerima => jumlah pesanan */
    public function byMethod(Period $period, ?int $storeId): array
    {
        $rows = $this->sold($period, $storeId)->toBase()->selectRaw('method, count(*) as orders')->groupBy('method')->pluck('orders', 'method');

        return collect(OrderMethod::cases())->mapWithKeys(fn (OrderMethod $m) => [$m->label() => (int) ($rows[$m->value] ?? 0)])->filter()->sortDesc()->all();
    }

    /** @return array<string, int> asal pesanan => jumlah pesanan */
    public function byChannel(Period $period, ?int $storeId): array
    {
        $rows = $this->sold($period, $storeId)->toBase()->selectRaw('channel, count(*) as orders')->groupBy('channel')->pluck('orders', 'channel');

        return collect(Order::CHANNELS)->mapWithKeys(fn ($label, $key) => [$label => (int) ($rows[$key] ?? 0)])->filter()->sortDesc()->all();
    }

    /**
     * Racikan yang diminta pembeli, dihitung dari gelas yang memang punya pilihan itu.
     *
     * @return Collection<int, array{name: string, percent: float, count: int}>
     */
    public function options(Period $period, ?int $storeId, int $limit = 6): Collection
    {
        $asked = $of = [];
        foreach ($this->items($period, $storeId)->where('kind', 'minuman')->toBase()->select('quantity', 'options')->cursor() as $row) {
            foreach (collect(json_decode($row->options ?? '[]', true))->unique(fn ($o) => $o['group'].$o['name']) as $option) {
                $of[$option['group']] = ($of[$option['group']] ?? 0) + $row->quantity;
                if (! $option['default']) {
                    $key = $option['group'].'|'.$option['name'];
                    $asked[$key] = ($asked[$key] ?? 0) + $row->quantity;
                }
            }
        }
        $drinks = max(1, (int) $this->items($period, $storeId)->where('kind', 'minuman')->sum('quantity'));

        return collect($asked)->map(function (int $count, string $key) use ($of, $drinks) {
            [$group, $name] = explode('|', $key);
            // Tambahan boleh dilewati, jadi pembaginya semua minuman, bukan yang memilih tambahan saja.
            $base = $group === 'Tambahan' ? $drinks : max(1, $of[$group]);
            $text = OptionText::name($name, $group);

            return ['name' => mb_strtoupper(mb_substr($text, 0, 1)).mb_substr($text, 1), 'percent' => $count / $base * 100, 'count' => $count];
        })->sortByDesc('percent')->take($limit)->values();
    }

    /**
     * Dua menu yang paling sering ada di pesanan yang sama.
     *
     * @return Collection<int, array{names: list<string>, count: int}>
     */
    public function pairs(Period $period, ?int $storeId, int $limit = 5): Collection
    {
        $count = [];
        $rows = $this->items($period, $storeId)->toBase()->select('order_id', 'name')->distinct()->orderBy('order_id')->orderBy('name')->get()->groupBy('order_id');
        foreach ($rows as $items) {
            $names = $items->pluck('name')->all();
            for ($i = 0; $i < count($names); $i++) {
                for ($j = $i + 1; $j < count($names); $j++) {
                    $count["{$names[$i]}|{$names[$j]}"] = ($count["{$names[$i]}|{$names[$j]}"] ?? 0) + 1;
                }
            }
        }
        arsort($count);

        return collect(array_slice($count, 0, $limit, true))->map(fn (int $n, string $key) => ['names' => explode('|', $key), 'count' => $n])->values();
    }

    /** Menit dari dibayar sampai siap. Nilai tengah, supaya satu pesanan yang lupa ditandai tidak mengacaukan. */
    public function minutesToReady(Period $period, ?int $storeId): ?int
    {
        $minutes = $this->sold($period, $storeId)->whereNull('scheduled_at')->whereNotNull('ready_at')->toBase()->select('paid_at', 'ready_at')->get()
            ->map(fn ($row) => (strtotime($row->ready_at) - strtotime($row->paid_at)) / 60)->filter(fn ($m) => $m >= 0);

        return $minutes->isEmpty() ? null : (int) round($minutes->median());
    }

    /** @return array{people: int, new: int, returning: int, share: int} pembeli yang punya kartu */
    public function customers(Period $period, ?int $storeId): array
    {
        $first = Order::query()->sold()->whereNotNull('member_id')->toBase()->selectRaw('member_id, min(day) as day')->groupBy('member_id')->pluck('day', 'member_id');
        $active = $this->sold($period, $storeId)->whereNotNull('member_id')->toBase()->distinct()->pluck('member_id');
        $new = $active->filter(fn ($id) => substr($first[$id], 0, 10) >= $period->from->toDateString())->count();

        return ['people' => $active->count(), 'new' => $new, 'returning' => $active->count() - $new, 'share' => $active->isEmpty() ? 0 : (int) round(($active->count() - $new) / $active->count() * 100)];
    }

    /**
     * Potongan yang akan dikenakan bila pesanan ambil dan antar dari web ini masuk lewat aplikasi pesan antar.
     *
     * @return array{sales: int, percent: int, amount: int}
     */
    public function commission(Period $period, ?int $storeId): array
    {
        $sales = (int) $this->sold($period, $storeId)->whereIn('method', [OrderMethod::Ambil, OrderMethod::Antar])->where('channel', 'web')->sum('subtotal');
        $percent = $this->settings->int('app_commission');

        return ['sales' => $sales, 'percent' => $percent, 'amount' => (int) round($sales * $percent / 100)];
    }

    /** @return Builder<Order> */
    public function orders(Period $period, ?int $storeId): Builder
    {
        return Order::query()->when($storeId, fn ($q) => $q->where('store_id', $storeId))->whereBetween('day', [$period->from->toDateString(), $period->to->toDateString()]);
    }

    /** @return Builder<Order> */
    private function sold(Period $period, ?int $storeId): Builder
    {
        return $this->orders($period, $storeId)->sold();
    }

    /** @return Builder<OrderItem> */
    private function items(Period $period, ?int $storeId): Builder
    {
        return OrderItem::query()->whereIn('order_id', $this->sold($period, $storeId)->select('id'));
    }
}
