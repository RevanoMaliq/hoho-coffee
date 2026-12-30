<?php

namespace Tests\Feature\Kelola;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\WaitTime;
use App\Support\Settings;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PapanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->barista());
    }

    private function press(Order $order, string $action, array $more = []): TestResponse
    {
        return $this->postJson("/kelola/papan/pesanan/{$order->token}", ['action' => $action, ...$more]);
    }

    public function test_pesanan_berjalan_dari_masuk_sampai_diambil(): void
    {
        $order = $this->paid();
        $this->getJson('/kelola/papan/isi')->assertOk()->assertJsonPath('orders.0.label', 'T-001')->assertJsonPath('orders.0.phone', '0812-3456-7890')->assertJsonPath('doneToday', 0);
        foreach (['diracik', 'siap', 'selesai'] as $status) {
            $this->press($order, 'maju')->assertOk();
            $this->assertSame($status, $order->fresh()->status->value);
        }
        $this->press($order, 'maju')->assertUnprocessable();
        $this->getJson('/kelola/papan/isi')->assertJson(['orders' => [], 'doneToday' => 1]);
        $this->assertSame(5, $order->events()->count());
    }

    public function test_pesanan_antar_melewati_kurir(): void
    {
        $order = $this->paid(['method' => 'antar', 'area' => 'Genteng', 'address' => 'Jl. Genteng Kali 12', 'items' => [$this->item('aren-latte', 2)]]);
        $seen = [];
        while ($order->fresh()->status->isOpen()) {
            $this->press($order, 'maju')->assertOk();
            $seen[] = $order->fresh()->status->value;
        }
        $this->assertSame(['diracik', 'siap', 'diantar', 'selesai'], $seen);
    }

    public function test_salah_tekan_bisa_dimundurkan_tetapi_pembayaran_tidak(): void
    {
        $order = $this->paid();
        $this->press($order, 'maju');
        $this->press($order, 'mundur')->assertOk();
        $this->assertSame(OrderStatus::Diterima, $order->fresh()->status);
        $this->press($order, 'mundur')->assertUnprocessable();
    }

    public function test_centang_pertama_memulai_racikan(): void
    {
        $order = $this->paid(['items' => [$this->item('aren-latte'), $this->item('americano')]]);
        $first = $order->items->first();
        $this->press($order, 'item', ['item' => $first->id])->assertOk();
        $this->assertSame(OrderStatus::Diracik, $order->fresh()->status);
        $this->assertNotNull($first->fresh()->done_at);
        $this->press($order, 'item', ['item' => $first->id])->assertOk();
        $this->assertNull($first->fresh()->done_at);

        $other = $this->paid([], self::PHONE_B);
        $this->press($order, 'item', ['item' => $other->items->first()->id])->assertNotFound();
    }

    public function test_yang_bayar_di_kasir_masuk_antrean_setelah_dibayar(): void
    {
        $order = $this->placed(['payment' => 'kasir']);
        $this->press($order, 'maju')->assertUnprocessable();
        $this->press($order, 'bayar')->assertOk();
        $this->press($order, 'bayar')->assertOk();
        $this->assertSame([OrderStatus::Diterima, PaymentStatus::Lunas], [$order->fresh()->status, $order->fresh()->payment_status]);
        $this->assertSame(2, $order->events()->count(), 'Menekan dua kali tidak mencatat dua pembayaran.');
    }

    public function test_batal_mencatat_alasan_dan_uang_yang_harus_kembali(): void
    {
        $order = $this->paid();
        $this->post("/kelola/pesanan/{$order->token}/aksi", ['aksi' => 'batal'])->assertSessionHasErrors('alasan');
        $this->post("/kelola/pesanan/{$order->token}/aksi", ['aksi' => 'batal', 'alasan' => 'Susu habis'])->assertSessionHasNoErrors();
        $this->assertSame(PaymentStatus::PerluDikembalikan, $order->fresh()->payment_status);
        $this->getJson("/api/pesanan/{$order->token}")->assertJsonPath('cancelReason', 'Susu habis');

        $this->post("/kelola/pesanan/{$order->token}/dikembalikan")->assertRedirect();
        $this->assertSame(PaymentStatus::Dikembalikan, $order->fresh()->payment_status);
        $this->post("/kelola/pesanan/{$order->token}/dikembalikan")->assertStatus(409);
    }

    public function test_pesanan_untuk_beberapa_hari_lagi_tetap_muncul_pada_harinya(): void
    {
        app(Settings::class)->put(['days_ahead' => 7]);
        $order = $this->paid(['scheduledAt' => '2027-01-02 12:00']);
        $this->travelTo('2027-01-02 11:40');
        $this->actingAs($this->barista())->getJson('/kelola/papan/isi')->assertJsonPath('orders.0.token', $order->token);
        $this->assertSame($order->drink_count, app(WaitTime::class)->drinksAhead($this->store()));
    }

    public function test_jeda_langsung_terlihat_pembeli(): void
    {
        $this->postJson('/kelola/papan/jeda', ['minutes' => 15])->assertOk();
        $this->assertNotNull($this->getJson('/api/awal')->json('stores.0.pausedUntil'));
        $this->order()->assertJsonValidationErrorFor('scheduledAt');
        $this->postJson('/kelola/papan/jeda', ['minutes' => 0])->assertOk();
        $this->order()->assertCreated();
        $this->postJson('/kelola/papan/jeda', ['minutes' => 7])->assertUnprocessable();
    }

    public function test_menu_habis_sampai_gerai_tutup(): void
    {
        $toggle = fn (string $state) => $this->postJson('/kelola/habis/aren-latte', ['gerai' => $this->store()->id, 'keadaan' => $state])->assertOk();
        $stopped = fn () => in_array($this->product('aren-latte')->id, $this->getJson('/api/awal')->json('stores.0.stops'), true);
        $toggle('hari-ini');
        $this->assertTrue($stopped());
        $this->travelTo('2026-12-29 00:01');
        $this->assertFalse($stopped());
        $toggle('lama');
        $this->travel(3)->days();
        $this->assertTrue($stopped());
        $toggle('ada');
        $this->assertFalse($stopped());
    }

    public function test_pesanan_kasir_langsung_lunas_dan_menyalakan_kartu_pembeli(): void
    {
        $this->paid();
        $table = $this->store()->tables()->where('name', '3')->first();
        $sale = ['items' => [$this->item('aren-latte', 2, [$this->option('suhu', 'Panas')])], 'method' => 'meja', 'table' => $table->name, 'name' => '', 'phone' => '0812-3456-7890', 'total' => 40000];
        $this->postJson('/kelola/kasir', [...$sale, 'total' => 1])->assertUnprocessable();
        $token = $this->postJson('/kelola/kasir', $sale)->assertCreated()->assertJson(['label' => 'T-002', 'total' => 40000, 'member' => 'Dewi'])->json('token');
        $order = Order::firstWhere('token', $token);
        $this->assertSame([OrderStatus::Diterima, 'kasir', '3', 'Dewi'], [$order->status, $order->channel, $order->table_name, $order->customer_name]);
        $this->assertSame($this->member()->id, $order->member_id);

        $this->get("/kelola/pesanan/{$token}/cetak")->assertOk()->assertSee('T-002');
        $this->get("/kelola/pesanan/{$token}/cetak?isi=gelas")->assertOk()->assertSee('Panas');
    }

    public function test_pencarian_pesanan(): void
    {
        $this->paid(['name' => 'Raka']);
        $this->paid(['name' => 'Citra', 'phone' => '0857 1111 2222'], self::PHONE_B);
        $find = fn (string $text) => $this->get('/kelola/pesanan?cari='.urlencode($text))->assertOk();
        $find('raka')->assertSee('T-001')->assertDontSee('T-002');
        $find('T-002')->assertSee('Citra')->assertDontSee('Raka');
        $find('085711112222')->assertSee('Citra')->assertDontSee('Raka');
    }
}
