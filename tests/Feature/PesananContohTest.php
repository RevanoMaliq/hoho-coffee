<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Member;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\DemoOrders;
use App\Services\SalesReport;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class PesananContohTest extends TestCase
{
    public function test_riwayat_dan_antrean_contoh_masuk_akal(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-28 19:30'));
        app(DemoOrders::class)->rebuild();

        $this->assertGreaterThan(1500, Order::count());
        $this->assertSame(Order::count(), Order::where('is_demo', true)->count());
        $this->assertSame(0, Order::where('created_at', '>', now())->count(), 'Tidak ada pesanan dari masa depan.');
        $this->assertSame(0, Order::where('customer_phone', 'not like', '62800000%')->count(), 'Nomor contoh tidak boleh milik orang sungguhan.');
        foreach (['tunjungan', 'g-walk', 'ptc'] as $slug) {
            $this->assertSame(7, Order::where('store_id', $this->store($slug)->id)->open()->count());
        }
        $hot = OrderItem::all()->filter(fn (OrderItem $item) => collect($item->options)->contains('effect', 'panas'));
        $this->assertGreaterThan(0, $hot->count());
        $this->assertSame(0, $hot->filter(fn (OrderItem $item) => collect($item->options)->contains('group', 'Es') || $item->note)->count(), 'Minuman panas tidak memakai es atau sedotan.');
        $this->assertSame(0, Member::whereDoesntHave('orders')->count());
        $this->assertGreaterThan(0, app(SalesReport::class)->today(null)['usual']);
    }

    public function test_antrean_diperbarui_saat_panel_dibuka_setelah_lama(): void
    {
        app(DemoOrders::class)->rebuild();
        $owner = $this->owner();
        $latest = fn () => Order::query()->max('created_at');
        $before = $latest();

        $this->travel(20)->minutes();
        $this->actingAs($owner)->get('/kelola')->assertOk();
        $this->assertSame($before, $latest(), 'Belum lama, jadi belum dibuat ulang.');

        $this->travel(3)->hours();
        $this->actingAs($owner)->get('/kelola')->assertOk();
        $this->assertGreaterThan($before, $latest());
        $this->assertSame(0, Order::query()->whereIn('status', OrderStatus::queueValues())->where('created_at', '<', now()->subHour())->count());
    }

    public function test_data_contoh_yang_sudah_dihapus_tidak_muncul_lagi(): void
    {
        app(DemoOrders::class)->rebuild();
        $owner = $this->owner();
        $this->actingAs($owner)->delete('/kelola/aturan/contoh')->assertRedirect();
        $this->assertSame([0, 0], [Order::count(), Member::count()]);
        $this->travel(5)->hours();
        $this->actingAs($owner)->get('/kelola')->assertOk();
        $this->assertSame(0, Order::count());
    }

    public function test_situs_resmi_tidak_pernah_membuat_data_contoh(): void
    {
        $order = Order::factory()->create(['store_id' => $this->store()->id, 'is_demo' => false]);
        config(['hoho.prototype' => false]);
        $this->actingAs($this->owner());
        $this->get('/kelola')->assertOk();
        $this->postJson('/kelola/papan/contoh')->assertNotFound();
        $this->post('/kelola/aturan/contoh')->assertNotFound();
        $this->assertSame([$order->id], Order::pluck('id')->all());
    }
}
