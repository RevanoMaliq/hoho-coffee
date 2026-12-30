<?php

namespace Tests\Feature\Kelola;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\SalesReport;
use App\Support\Period;
use Carbon\CarbonImmutable;
use Database\Factories\OrderFactory;
use Tests\TestCase;
use ZipArchive;

class LaporanTest extends TestCase
{
    private function sale(string $time, int $subtotal = 20000, string $store = 'tunjungan'): OrderFactory
    {
        return Order::factory()->at($time)->state(['store_id' => $this->store($store)->id, 'subtotal' => $subtotal]);
    }

    private function report(): SalesReport
    {
        return app(SalesReport::class);
    }

    public function test_penjualan_tanpa_ongkir_tanpa_yang_batal_dan_tanpa_yang_belum_dibayar(): void
    {
        $this->sale('2026-12-28 11:00', 50000)->create(['voucher_discount' => 5000, 'delivery_fee' => 8000, 'total' => 53000, 'drink_count' => 2]);
        $this->sale('2026-12-28 12:00', 15000, 'g-walk')->create();
        $this->sale('2026-12-28 12:10')->create(['status' => OrderStatus::Batal, 'payment_status' => PaymentStatus::PerluDikembalikan]);
        $this->sale('2026-12-28 12:20')->create(['status' => OrderStatus::MenungguBayar, 'payment_status' => PaymentStatus::Belum]);
        $this->sale('2026-12-27 12:00')->create();

        $totals = $this->report()->totals(Period::last(1), null);
        $this->assertSame(['orders' => 2, 'sales' => 60000, 'average' => 30000, 'drinks' => 3, 'delivery' => 8000, 'discounts' => 5000, 'cancelled' => 1], $totals);
        $this->assertSame(45000, $this->report()->totals(Period::last(1), $this->store()->id)['sales']);
        $this->assertSame([20000, 60000], array_column($this->report()->daily(Period::last(2), null), 'sales'));
    }

    public function test_pembanding_hari_ini_kosong_kalau_datanya_terlalu_sedikit(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-28 13:00'));
        foreach (range(1, 4) as $week) {
            $day = CarbonImmutable::parse('2026-12-28')->subWeeks($week)->toDateString();
            $this->sale("{$day} 11:00")->count(7)->create();
            $this->sale("{$day} 20:00")->count(5)->create();
        }
        $this->assertNull($this->report()->today(null)['usual'], 'Sampai pukul 13.00 rata-ratanya baru tujuh pesanan.');
        $this->travelTo(CarbonImmutable::parse('2026-12-28 21:00'));
        $this->assertSame(12 * 20000, $this->report()->today(null)['usual']);
        $this->assertSame('Senin', $this->report()->today(null)['weekday']);
    }

    public function test_sebelum_buka_yang_dilihat_penjualan_hari_kerja_sebelumnya(): void
    {
        $this->sale('2026-12-27 12:00')->count(2)->create();
        $this->travelTo(CarbonImmutable::parse('2026-12-28 08:30'));
        $morning = $this->report()->today(null);
        $this->assertSame([40000, 'Minggu kemarin', false], [$morning['sales'], $morning['title'], $morning['running']]);
        $this->actingAs($this->owner())->get('/kelola')->assertOk()->assertSee('Penjualan Minggu kemarin')->assertSee('Pesanan baru dijadwalkan setelah buka');

        $this->travelTo(CarbonImmutable::parse('2026-12-28 10:05'));
        $opened = $this->report()->today(null);
        $this->assertSame([0, 'Senin ini', true], [$opened['sales'], $opened['title'], $opened['running']]);
    }

    public function test_rata_rata_per_jam_menaruh_dini_hari_di_ujung(): void
    {
        $this->sale('2026-12-28 23:10')->count(2)->create();
        $this->sale('2026-12-29 00:30')->create(['day' => '2026-12-28']);
        $this->travelTo(CarbonImmutable::parse('2026-12-29 01:00'));
        ['hours' => $hours, 'rows' => $rows, 'max' => $max] = $this->report()->week(Period::last(7), null);
        $this->assertSame([23, 0], $hours);
        $this->assertSame([2.0, 1.0, 2.0], [$rows[1][23], $rows[1][0], $max]);
    }

    public function test_racikan_dan_pasangan_menu(): void
    {
        $sweet = [$this->option('gula', 'Sedikit'), $this->option('tambahan', 'Espresso'), $this->option('tambahan', 'Espresso')];
        $this->paid(['items' => [$this->item('aren-latte', 1, $sweet), $this->item('suki-bowl')]]);
        $this->paid(['items' => [$this->item('aren-latte', 3), $this->item('suki-bowl')]], self::PHONE_B);

        $options = $this->report()->options(Period::last(1), null)->pluck('percent', 'name')->all();
        $this->assertEquals(['Gula sedikit' => 25.0, 'Espresso' => 25.0], $options, 'Dua kali espresso di satu gelas dihitung sekali.');
        $this->assertSame([['names' => ['Aren Latte', 'Suki Bowl'], 'count' => 2]], $this->report()->pairs(Period::last(1), null)->all());
    }

    public function test_komisi_hanya_dari_pesanan_web_yang_diambil_atau_diantar(): void
    {
        $this->sale('2026-12-28 11:00', 100000)->create();
        $this->sale('2026-12-28 11:00', 40000)->create(['channel' => 'kasir']);
        $this->sale('2026-12-28 11:00', 40000)->create(['method' => 'meja', 'channel' => 'meja']);
        $this->assertSame(['sales' => 100000, 'percent' => 20, 'amount' => 20000], $this->report()->commission(Period::last(1), null));
    }

    public function test_pelanggan_baru_dan_yang_kembali(): void
    {
        $this->travelTo('2026-12-20 13:00');
        $this->paid();
        $this->travelTo('2026-12-28 13:00');
        $this->paid();
        $this->paid([], self::PHONE_B);
        $this->assertSame(['people' => 2, 'new' => 1, 'returning' => 1, 'share' => 50], $this->report()->customers(Period::last(3), null));
    }

    public function test_unduhan_excel_bisa_dibuka_dan_aman_dari_rumus(): void
    {
        $this->paid(['name' => '=HYPERLINK("x")']);
        $file = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($file, $this->actingAs($this->owner())->get('/kelola/laporan/unduh')->assertOk()->getContent());
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($file));
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($file);
        $this->assertNotFalse(simplexml_load_string($sheet));
        $this->assertStringContainsString('=HYPERLINK', $sheet);
        $this->assertStringNotContainsString('<f>', $sheet, 'Isian pembeli harus tersimpan sebagai teks, bukan rumus.');
    }

    public function test_halaman_laporan_terbuka_dengan_dan_tanpa_data(): void
    {
        $this->actingAs($this->owner());
        $this->get('/kelola')->assertOk();
        $this->get('/kelola/laporan')->assertOk();
        $this->paid(['items' => [$this->item('aren-latte', 2), $this->item('suki-bowl')]]);
        $this->get('/kelola')->assertOk()->assertSee('Rp');
        $this->get('/kelola/laporan?dari=2026-12-01&sampai=2026-12-28')->assertOk()->assertSee('Aren Latte');
        $this->get('/kelola/laporan?dari=2026-12-28&sampai=2026-12-01')->assertSessionHasErrors('sampai');
        $this->get('/kelola/laporan?dari=2020-01-01')->assertOk();
    }
}
