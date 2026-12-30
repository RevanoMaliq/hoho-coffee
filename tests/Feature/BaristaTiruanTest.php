<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use Tests\TestCase;

/** Di prototipe, pesanan contoh berjalan sendiri selama tidak ada orang di layar barista. */
class BaristaTiruanTest extends TestCase
{
    private function ask(Order $order, int $seconds = 0): string
    {
        $this->travel($seconds)->seconds();

        return $this->getJson("/api/pesanan/{$order->token}")->assertOk()->json('status');
    }

    public function test_pesanan_berjalan_sendiri_sampai_selesai_dan_menyalakan_lampu(): void
    {
        $order = $this->paid(['items' => [$this->item('aren-latte', 2), $this->item('suki-bowl')]]);
        $this->assertSame('diterima', $this->ask($order, 3));
        $this->assertSame('diracik', $this->ask($order, 5));
        $this->assertSame([false, false], $order->items()->pluck('done_at')->map(fn ($at) => $at !== null)->all());

        // Isi pesanan dicentang satu per satu, baru pesanannya siap.
        $this->ask($order, 6);
        $this->assertSame([true, false], $order->items()->pluck('done_at')->map(fn ($at) => $at !== null)->all());
        $this->assertSame('diracik', $this->ask($order, 6));
        $this->assertSame('siap', $this->ask($order, 4));
        $this->assertSame('siap', $this->ask($order, 10));
        $this->assertSame('selesai', $this->ask($order, 15));
        $this->assertSame(2, $order->member->refresh()->windows);
    }

    public function test_pesanan_antar_melewati_kurir_dan_hanya_maju_satu_langkah_sekali_tanya(): void
    {
        $order = $this->paid(['method' => 'antar', 'area' => 'Genteng', 'address' => 'Jl. Genteng Kali 12, pagar hijau', 'items' => [$this->item('aren-latte', 2)]]);
        $seen = array_map(fn () => $this->ask($order, 600), range(1, 6));
        $this->assertSame(['diracik', 'diracik', 'siap', 'diantar', 'selesai', 'selesai'], $seen);
    }

    public function test_istirahat_selama_ada_orang_di_layar_barista(): void
    {
        $order = $this->paid();
        $this->actingAs($this->barista())->getJson('/kelola/papan/isi')->assertOk();
        $this->assertSame('diterima', $this->ask($order, 10));

        $other = $this->paid(['phone' => '0812 0000 1111']);
        $this->travel(20)->seconds();
        $this->postJson('/api/demo/papan', ['tokens' => [$other->token]])->assertOk();
        $this->assertSame('diterima', $this->ask($other));
        $this->assertSame('diracik', $this->ask($order), 'Layar demo hanya menahan pesanan milik pengunjungnya sendiri.');
        $this->assertSame('diracik', $this->ask($other, 20));
    }

    public function test_tidak_menyentuh_pesanan_terjadwal_atau_yang_belum_dibayar(): void
    {
        $later = $this->paid(['scheduledAt' => '2026-12-28 17:00']);
        $unpaid = $this->placed();
        $this->assertSame('diterima', $this->ask($later, 600));
        $this->assertSame('menunggu_bayar', $this->ask($unpaid));
        $this->travelTo('2026-12-28 16:40');
        $this->assertSame('diracik', $this->ask($later));
    }

    public function test_pesanan_terjadwal_bisa_dianggap_sudah_waktunya(): void
    {
        $order = $this->paid(['scheduledAt' => '2026-12-28 17:00']);
        $this->assertSame('diterima', $this->ask($order, 60));
        $this->postJson("/api/pesanan/{$order->token}/waktunya-contoh")->assertOk()->assertJsonPath('scheduledAt', null);
        $this->assertTrue($order->refresh()->promised_at->between(now(), now()->addMinutes(40)));
        $this->assertSame('diracik', $this->ask($order));
        $this->postJson("/api/pesanan/{$order->token}/waktunya-contoh")->assertUnprocessable();

        config(['hoho.prototype' => false]);
        $this->postJson("/api/pesanan/{$order->token}/waktunya-contoh")->assertNotFound();
    }

    public function test_tidak_ada_di_situs_resmi(): void
    {
        $order = $this->paid();
        config(['hoho.prototype' => false]);
        $this->assertSame('diterima', $this->ask($order, 600));
        $this->assertSame(OrderStatus::Diterima, $order->refresh()->status);
    }
}
