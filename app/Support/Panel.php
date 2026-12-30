<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Gerai yang sedang dilihat di panel. Barista selalu terkunci pada gerainya sendiri. */
class Panel
{
    private const KEY = 'kelola_gerai';

    /** @var Collection<int, Store>|null */
    private ?Collection $stores = null;

    public function __construct(private readonly Request $request) {}

    public function user(): User
    {
        return $this->request->user();
    }

    public function storeId(): ?int
    {
        if (! $this->user()->role->seesAllStores()) {
            return $this->user()->store_id ?? 0;
        }
        $id = $this->request->session()->get(self::KEY);

        return $id && $this->stores()->contains('id', $id) ? (int) $id : null;
    }

    public function choose(?int $storeId): void
    {
        $this->request->session()->put(self::KEY, $storeId);
    }

    public function store(): ?Store
    {
        return $this->stores()->firstWhere('id', $this->storeId());
    }

    /** @return Collection<int, Store> gerai yang boleh dilihat pengguna ini */
    public function stores(): Collection
    {
        return $this->stores ??= Store::query()->orderBy('sort')->orderBy('name')
            ->when(! $this->user()->role->seesAllStores(), fn ($q) => $q->whereKey($this->user()->store_id ?? 0))->get();
    }

    /**
     * Pesanan yang menunggu diracik, untuk lencana di menu dan pemberitahuan.
     *
     * @return array{baru: int, terakhir: int}
     */
    public function pulse(): array
    {
        $row = Order::query()->visibleTo($this->user(), $this->storeId())->where('status', OrderStatus::Diterima)
            ->toBase()->selectRaw('count(*) as jumlah, max(id) as terakhir')->first();

        return ['baru' => (int) $row->jumlah, 'terakhir' => (int) $row->terakhir];
    }

    /** Gerai untuk halaman yang hanya bisa menampilkan satu gerai, seperti layar barista. */
    public function singleStore(): ?Store
    {
        return $this->store() ?? $this->stores()->first();
    }
}
