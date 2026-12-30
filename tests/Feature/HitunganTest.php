<?php

namespace Tests\Feature;

use App\Enums\OrderMethod;
use App\Models\Member;
use App\Models\Option;
use App\Models\Product;
use App\Models\Voucher;
use App\Services\Pricing;
use App\Services\Quote;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HitunganTest extends TestCase
{
    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $more
     */
    private function cart(array $items, OrderMethod $method = OrderMethod::Ambil, ...$more): Quote
    {
        return app(Pricing::class)->quote($this->store(), $method, $items, ...$more);
    }

    public function test_harga_selalu_dari_menu(): void
    {
        $quote = $this->cart([$this->item('aren-latte', 2), $this->item('americano')]);
        $this->assertSame(2 * 20000 + 13000, $quote->total());
        $this->assertSame(3, $quote->drinks());

        // Angka yang dikirim peramban tidak ada pengaruhnya.
        $this->quote(['items' => [[...$this->item('aren-latte'), 'price' => 1, 'unit' => 1]]])->assertOk()->assertJsonPath('total', 20000);
    }

    public function test_pilihan_wajib_yang_kosong_diisi_bawaannya(): void
    {
        $line = $this->cart([$this->item('aren-latte')])->lines->first();
        $this->assertSame(['Dingin', 'Reguler', 'Normal', 'Normal'], array_map(fn (Option $o) => $o->name, $line->options));
    }

    public function test_harga_pilihan_ikut_ditambahkan(): void
    {
        $options = [$this->option('ukuran', 'Besar'), $this->option('tambahan', 'Espresso'), $this->option('tambahan', 'Espresso')];
        $this->assertSame(20000 + 5000 + 2 * 5000, $this->cart([$this->item('aren-latte', 1, $options)])->total());
    }

    public function test_tambahan_paling_banyak_tiga_kali(): void
    {
        $this->assertSame(20000 + 3 * 5000, $this->cart([$this->item('aren-latte', 1, array_fill(0, 7, $this->option('tambahan', 'Espresso')))])->total());
    }

    public function test_pilihan_milik_menu_lain_dibuang(): void
    {
        // Porsi besar hanya ada di camilan. Kalau dikirim untuk Aren Latte, harganya tidak berubah.
        $quote = $this->cart([$this->item('aren-latte', 1, [$this->option('porsi', 'Besar'), 999999])]);
        $this->assertSame(20000, $quote->total());
    }

    public function test_minuman_panas_tidak_punya_takaran_es(): void
    {
        $line = $this->cart([$this->item('aren-latte', 1, [$this->option('suhu', 'Panas'), $this->option('es', 'Sedikit')])])->lines->first();
        $this->assertNotContains('es', array_map(fn (Option $o) => $o->group->slug, $line->options));
    }

    public function test_menu_habis_dan_menu_yang_sudah_dihapus_diberitahukan(): void
    {
        $store = $this->store();
        $latte = $this->product('aren-latte');
        $latte->stops()->create(['store_id' => $store->id, 'until' => null]);
        $gone = Product::factory()->create();
        $items = [$this->item('aren-latte'), $this->item($gone->slug), $this->item('americano')];
        $gone->delete();

        $quote = $this->cart($items);
        $this->assertSame(['Aren Latte sedang habis di gerai ini.', 'Menu ini sudah tidak ada.'], array_column($quote->problems, 'message'));
        $this->assertSame(13000, $quote->subtotal, 'Sisanya tetap dihitung.');

        // Di gerai lain menunya masih ada.
        $this->assertSame([], app(Pricing::class)->quote($this->store('g-walk'), OrderMethod::Ambil, [$this->item('aren-latte')])->problems);
    }

    public function test_minuman_gratis_memotong_yang_termahal_sampai_batasnya(): void
    {
        $member = new Member(['rewards' => 1]);
        $items = [$this->item('americano'), $this->item('spanish-latte', 1, [$this->option('ukuran', 'Besar'), $this->option('tambahan', 'Espresso')]), $this->item('suki-bowl')];
        $this->assertSame(25000, $this->cart($items, member: $member, useReward: true)->rewardDiscount, 'Nilainya Rp35.000, tetapi batasnya Rp25.000.');
        $this->assertSame(13000, $this->cart([$this->item('americano', 2)], member: $member, useReward: true)->rewardDiscount, 'Hanya satu gelas yang gratis.');
        $this->assertSame(0, $this->cart([$this->item('suki-bowl')], member: $member, useReward: true)->rewardDiscount, 'Makanan tidak ikut.');
        $this->assertSame(0, $this->cart($items, member: new Member, useReward: true)->rewardDiscount, 'Kartunya belum penuh.');
    }

    #[DataProvider('distances')]
    public function test_ongkir_mengikuti_jarak(float $km, int $fee): void
    {
        $this->assertSame($fee, app(Pricing::class)->deliveryFee($km));
    }

    public static function distances(): array
    {
        return [[0.5, 8000], [2.0, 8000], [2.1, 10500], [3.0, 10500], [3.1, 13000], [7.0, 20500]];
    }

    public function test_antar_butuh_daerah_dan_belanja_cukup(): void
    {
        $message = fn (Quote $quote) => implode(' ', array_column($quote->problems, 'message'));
        $two = [$this->item('aren-latte', 2)];
        $this->assertStringContainsString('Pilih daerah tujuan', $message($this->cart($two, OrderMethod::Antar)));
        $this->assertSame('', $message($this->cart($two, OrderMethod::Antar, place: ['area' => 'Genteng'])));
        $this->assertStringContainsString('paling sedikit Rp30.000', $message($this->cart([$this->item('aren-latte')], OrderMethod::Antar, place: ['area' => 'Genteng'])));
        $this->assertStringContainsString('Antar paling jauh 7 km', $message($this->cart($two, OrderMethod::Antar, place: ['area' => 'Benowo'])));
        $this->store()->update(['has_delivery' => false]);
        $this->assertStringContainsString('belum melayani antar', $message($this->cart($two, OrderMethod::Antar, place: ['area' => 'Genteng'])));
    }

    public function test_pengaturan_pemilik_langsung_dipakai(): void
    {
        app(Settings::class)->put(['delivery_base' => 5000, 'reward_max' => 10000]);
        $this->assertSame(5000, app(Pricing::class)->deliveryFee(1));
        $this->assertSame(10000, $this->cart([$this->item('aren-latte')], member: new Member(['rewards' => 1]), useReward: true)->rewardDiscount);
    }

    /** @param array<string, mixed> $more */
    private function voucher(string $code, int $lattes, string $time = '2026-12-28 13:00', OrderMethod $method = OrderMethod::Ambil, ...$more): string|int
    {
        $quote = $this->cart([$this->item('aren-latte', $lattes)], $method, ...['voucherCode' => $code, 'at' => CarbonImmutable::parse($time), ...$more]);

        return $quote->voucherProblem ?? $quote->voucherDiscount;
    }

    public function test_voucher_persen_dengan_batas_dan_belanja_minimal(): void
    {
        $this->assertSame('Belanja Rp10.000 lagi untuk memakai voucher ini.', $this->voucher('KENALAN', 1));
        $this->assertSame(8000, $this->voucher('KENALAN', 2));
        $this->assertSame(10000, $this->voucher('KENALAN', 5), 'Dua puluh persen dari Rp100.000, tetapi batasnya Rp10.000.');
    }

    public function test_kode_voucher_boleh_huruf_kecil(): void
    {
        $this->assertSame(8000, $this->voucher(' kenalan ', 2));
        $this->assertSame('Kode voucher ini tidak dikenal.', $this->voucher('NGAWUR', 2));
    }

    public function test_voucher_jam_tertentu_berlaku_sampai_menit_terakhir(): void
    {
        $outside = 'Berlaku pukul 14.00 sampai 17.00.';
        $this->assertSame($outside, $this->voucher('SOREADEM', 2, '2026-12-28 13:59:59'));
        $this->assertSame(5000, $this->voucher('SOREADEM', 2, '2026-12-28 14:00'));
        $this->assertSame(5000, $this->voucher('SOREADEM', 2, '2026-12-28 17:00:45'));
        $this->assertSame($outside, $this->voucher('SOREADEM', 2, '2026-12-28 17:01'));
    }

    public function test_voucher_pesan_bareng_dan_voucher_ongkir(): void
    {
        $this->assertSame('Berlaku untuk pesan bareng.', $this->voucher('BARENGAN', 4));
        $this->assertSame('Tambah 1 minuman lagi untuk memakai voucher ini.', $this->voucher('BARENGAN', 3, isGroup: true));
        $this->assertSame(8000, $this->voucher('BARENGAN', 4, isGroup: true));
        $this->assertSame('Berlaku untuk diantar.', $this->voucher('ANTARGRATIS', 3));
        $this->assertSame(8000, $this->voucher('ANTARGRATIS', 3, method: OrderMethod::Antar, place: ['area' => 'Tegalsari']));
    }

    public function test_tanggal_dan_kuota_voucher(): void
    {
        $voucher = Voucher::create(['code' => 'TAHUNBARU', 'name' => 'Uji', 'kind' => 'nominal', 'amount' => 90000, 'starts_on' => '2026-12-31', 'ends_on' => '2027-01-01', 'is_public' => true, 'is_active' => true]);
        $this->assertSame('Voucher ini sudah tidak berlaku.', $this->voucher('TAHUNBARU', 1, '2026-12-30 23:59'));
        $this->assertSame(20000, $this->voucher('TAHUNBARU', 1, '2026-12-31 10:00'), 'Potongan tidak pernah lebih besar dari belanjanya.');
        $this->assertSame(20000, $this->voucher('TAHUNBARU', 1, '2027-01-01 23:59'));
        $this->assertSame('Voucher ini sudah tidak berlaku.', $this->voucher('TAHUNBARU', 1, '2027-01-02 10:00'));
        $voucher->update(['is_active' => false]);
        $this->assertSame('Voucher ini sudah tidak berlaku.', $this->voucher('TAHUNBARU', 1, '2026-12-31 10:00'));
    }
}
