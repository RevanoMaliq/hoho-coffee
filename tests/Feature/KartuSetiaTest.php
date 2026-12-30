<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\OrderFlow;
use Tests\TestCase;

class KartuSetiaTest extends TestCase
{
    private function finish(Order $order): Order
    {
        while ($order->status !== OrderStatus::Selesai) {
            app(OrderFlow::class)->advance($order);
        }

        return $order;
    }

    private function buy(int $drinks, array $changes = []): Order
    {
        return $this->finish($this->paid(['items' => [$this->item('aren-latte', $drinks), $this->item('suki-bowl')], ...$changes]));
    }

    /** @return list<int> lampu menyala, minuman gratis, dan minuman seumur kartu */
    private function card(): array
    {
        $card = $this->getJson('/api/saya', ['X-Perangkat' => self::PHONE_A])->assertOk();

        return [$card->json('windows'), $card->json('rewards'), $card->json('drinks')];
    }

    public function test_kartu_kosong_sebelum_pesanan_pertama(): void
    {
        $this->assertSame([0, 0, 0], $this->card());
        $this->assertNull($this->member(), 'Orang yang hanya melihat-lihat tidak dicatat.');
        $this->getJson('/api/saya')->assertOk()->assertJson(['windows' => 0, 'hasOrdered' => false]);
    }

    public function test_lampu_menyala_setelah_minuman_diterima(): void
    {
        $order = $this->paid(['items' => [$this->item('aren-latte', 3), $this->item('suki-bowl')]]);
        $this->assertSame([0, 0, 0], $this->card(), 'Belum diracik, belum menyala.');
        $this->finish($order);
        $this->assertSame([3, 0, 3], $this->card(), 'Makanan tidak menyalakan lampu.');
    }

    public function test_delapan_lampu_menjadi_satu_minuman_gratis(): void
    {
        $this->buy(6);
        $this->buy(5);
        $this->assertSame([3, 1, 11], $this->card());
    }

    public function test_memakai_minuman_gratis(): void
    {
        $this->buy(8);
        $order = $this->placed(['reward' => true, 'items' => [$this->item('aren-latte', 2)]]);
        $this->assertSame([20000, 20000], [$order->reward_discount, $order->total]);
        $this->assertSame([0, 0, 8], $this->card(), 'Hadiah langsung terpakai supaya tidak bisa dipakai dua kali.');
        $this->quote(['reward' => true])->assertJsonPath('rewardDiscount', 0);

        $this->postJson("/api/pesanan/{$order->token}/bayar-contoh");
        $this->finish($order->fresh());
        $this->assertSame([1, 0, 9], $this->card(), 'Minuman yang gratis tidak menyalakan lampu lagi.');
    }

    public function test_hadiah_kembali_saat_pesanan_batal(): void
    {
        $this->buy(8);
        $order = $this->placed(['reward' => true]);
        $this->assertSame(0, $order->total);
        $this->postJson("/api/pesanan/{$order->token}/batal")->assertOk();
        $this->assertSame([0, 1, 8], $this->card());
    }

    public function test_salah_tekan_selesai_memadamkan_lampunya_lagi(): void
    {
        $this->buy(7);
        $order = $this->buy(2);
        $this->assertSame([1, 1, 9], $this->card());
        app(OrderFlow::class)->rewind($order);
        $this->assertSame([7, 0, 7], $this->card());
        app(OrderFlow::class)->advance($order);
        $this->assertSame([1, 1, 9], $this->card());
    }
}
