<?php

namespace Tests;

use App\Models\Member;
use App\Models\Option;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;

/** Gerai, menu, dan voucher dari database/data sudah terisi. Akun dan pesanan contoh tidak ikut. */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** Kunci dua ponsel berbeda, seperti yang dibuat di peramban pembeli. */
    protected const PHONE_A = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    protected const PHONE_B = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        // Senin siang saat semua gerai buka, supaya aturan hari dan jam selalu memberi hasil yang sama.
        $this->travelTo(CarbonImmutable::parse('2026-12-28 13:00'));
    }

    /** Di server sungguhan tiap permintaan mulai dari nol. Di uji, isi container bertahan, jadi dibersihkan di sini. */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app->forgetScopedInstances();
        collect($this->app['router']->getRoutes()->getRoutes())->each->flushController();

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    protected function store(string $slug = 'tunjungan'): Store
    {
        return Store::query()->with('hours')->where('slug', $slug)->firstOrFail();
    }

    protected function product(string $slug): Product
    {
        return Product::query()->where('slug', $slug)->firstOrFail();
    }

    protected function option(string $group, string $name): int
    {
        return Option::query()->where('name', $name)->whereRelation('group', 'slug', $group)->value('id') ?? $this->fail("Pilihan {$group} {$name} tidak ada.");
    }

    /**
     * Satu baris keranjang.
     *
     * @param  list<int>  $options
     * @return array<string, mixed>
     */
    protected function item(string $slug, int $quantity = 1, array $options = [], ?string $note = null, ?string $person = null): array
    {
        return ['product' => $this->product($slug)->id, 'quantity' => $quantity, 'options' => $options, 'note' => $note, 'person' => $person];
    }

    /** @param array<string, mixed> $changes */
    protected function quote(array $changes = [], string $phone = self::PHONE_A): TestResponse
    {
        return $this->postJson('/api/hitung', [...$this->basket(), ...$changes], ['X-Perangkat' => $phone]);
    }

    /**
     * Memesan seperti di ponsel: total dihitung dulu, lalu dikirim bersama pesanannya.
     *
     * @param  array<string, mixed>  $changes
     */
    protected function order(array $changes = [], string $phone = self::PHONE_A): TestResponse
    {
        $total = $changes['total'] ?? $this->quote([...array_diff_key($changes, ['group' => 1]), 'isGroup' => isset($changes['group'])], $phone)->json('total', 0);

        return $this->postJson('/api/pesanan', [...$this->basket(), 'payment' => 'qris', 'name' => 'Dewi', 'phone' => '0812 3456 7890', ...$changes, 'total' => $total], ['X-Perangkat' => $phone]);
    }

    /** @param array<string, mixed> $changes */
    protected function placed(array $changes = [], string $phone = self::PHONE_A): Order
    {
        return Order::query()->where('token', $this->order($changes, $phone)->assertCreated()->json('token'))->firstOrFail();
    }

    /** @param array<string, mixed> $changes */
    protected function paid(array $changes = [], string $phone = self::PHONE_A): Order
    {
        $order = $this->placed($changes, $phone);
        $this->postJson("/api/pesanan/{$order->token}/bayar-contoh")->assertOk();

        return $order->fresh();
    }

    protected function member(string $phone = self::PHONE_A): ?Member
    {
        return Member::query()->firstWhere('key_hash', Member::hashKey($phone));
    }

    protected function owner(): User
    {
        return User::factory()->create();
    }

    protected function admin(): User
    {
        return User::factory()->admin()->create();
    }

    protected function barista(string $store = 'tunjungan'): User
    {
        return User::factory()->staff($this->store($store))->create();
    }

    /** @return array<string, mixed> */
    private function basket(): array
    {
        return ['store' => 'tunjungan', 'method' => 'ambil', 'items' => [$this->item('aren-latte')]];
    }
}
