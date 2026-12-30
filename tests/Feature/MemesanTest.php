<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Store;
use App\Models\StoreClosure;
use App\Models\Voucher;
use App\Services\OrderFlow;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MemesanTest extends TestCase
{
    public function test_memesan_membayar_lalu_masuk_antrean(): void
    {
        $response = $this->order(['items' => [$this->item('aren-latte', 2, [$this->option('gula', 'Sedikit')], 'jangan terlalu dingin')]])->assertCreated()
            ->assertJson(['status' => 'menunggu_bayar', 'label' => 'T-001', 'name' => 'Dewi', 'total' => 40000, 'canCancel' => true, 'isDemo' => true]);
        $this->assertStringContainsString('CONTOH, BUKAN PEMBAYARAN', $response->json('qr.payload'));
        $this->assertSame('2026-12-28T13:15:00+07:00', $response->json('payBefore'));

        $this->postJson("/api/pesanan/{$response->json('token')}/bayar-contoh")->assertOk()->assertJson(['status' => 'diterima', 'paymentStatus' => 'lunas', 'qr' => null]);
        $order = Order::sole();
        $this->assertSame('6281234567890', $order->customer_phone);
        $this->assertSame('jangan terlalu dingin', $order->items->sole()->note);
        $this->assertTrue($order->promised_at->isFuture());
        $this->assertSame(['menunggu_bayar', 'diterima'], $order->events->map(fn ($e) => $e->status->value ?? $e->status)->all());
    }

    public function test_total_yang_berbeda_dari_server_ditolak(): void
    {
        $this->order(['total' => 1000])->assertUnprocessable()->assertJsonPath('errors.total.0', 'Totalnya berubah menjadi Rp20.000. Periksa lagi sebelum memesan.');
        $this->assertSame(0, Order::count());
    }

    public function test_nomor_antrean_berurutan_per_gerai_dan_mulai_lagi_tiap_hari(): void
    {
        $labels = fn (string $store) => $this->order(['store' => $store], fake()->unique()->sha256())->assertCreated()->json('label');
        $this->assertSame(['T-001', 'T-002', 'G-001', 'T-003'], [$labels('tunjungan'), $labels('tunjungan'), $labels('g-walk'), $labels('tunjungan')]);
        $this->travelTo(CarbonImmutable::parse('2026-12-29 11:00'));
        $this->assertSame('T-001', $labels('tunjungan'));
    }

    public function test_pesanan_lewat_tengah_malam_melanjutkan_nomor_kemarin(): void
    {
        $store = Store::factory()->open('16:00', '02:00')->create(['letter' => 'Z']);
        $this->travelTo(CarbonImmutable::parse('2026-12-28 23:50'));
        $this->assertSame('Z-001', $this->order(['store' => $store->slug])->json('label'));
        $this->travelTo(CarbonImmutable::parse('2026-12-29 00:20'));
        $order = $this->placed(['store' => $store->slug]);
        $this->assertSame('Z-002', $order->label());
        $this->assertSame('2026-12-28', $order->day->toDateString());
    }

    public function test_gerai_tutup_jeda_atau_libur_tidak_menerima_pesanan(): void
    {
        $this->store()->update(['paused_until' => now()->addMinutes(30)]);
        $this->order()->assertJsonPath('errors.scheduledAt.0', 'Gerai ini sedang menutup pesanan sebentar. Coba lagi pukul 13.30.');
        StoreClosure::create(['store_id' => $this->store('g-walk')->id, 'date' => '2026-12-28']);
        $this->order(['store' => 'g-walk'])->assertJsonPath('errors.scheduledAt.0', 'G-Walk sedang tutup. Pilih waktu saat gerai buka.');
        $this->travelTo(CarbonImmutable::parse('2026-12-29 00:05'));
        $this->order()->assertJsonValidationErrorFor('scheduledAt');
        $this->store('ptc')->update(['is_active' => false]);
        $this->order(['store' => 'ptc', 'total' => 20000])->assertJsonValidationErrorFor('store');
    }

    #[DataProvider('times')]
    public function test_waktu_terjadwal(string $time, bool $accepted): void
    {
        $response = $this->order(['scheduledAt' => $time]);
        $accepted ? $response->assertCreated() : $response->assertJsonPath('errors.scheduledAt.0', 'Waktu itu sudah tidak bisa dipilih. Pilih waktu lain.');
    }

    public static function times(): array
    {
        return [
            'nanti sore' => ['2026-12-28 16:30', true], 'terlalu dekat' => ['2026-12-28 13:15', false], 'bukan kelipatan 15 menit' => ['2026-12-28 16:35', false],
            'seperempat jam sebelum tutup' => ['2026-12-28 23:45', true], 'tepat saat tutup' => ['2026-12-29 00:00', false], 'sebelum buka' => ['2026-12-29 09:45', false],
            'besok tepat saat buka' => ['2026-12-29 10:00', false], 'seperempat jam setelah buka' => ['2026-12-29 10:15', true], 'lusa' => ['2026-12-30 12:00', false], 'kemarin' => ['2026-12-27 12:00', false],
        ];
    }

    public function test_pesan_dari_malam_untuk_besok_masuk_nomor_besok(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-28 23:55'));
        $order = $this->placed(['scheduledAt' => '2026-12-29 12:00']);
        $this->assertSame('2026-12-29', $order->day->toDateString());
    }

    /** @param array<string, mixed> $changes */
    #[DataProvider('mistakes')]
    public function test_isian_yang_salah_dijelaskan(array $changes, string $field, string $message): void
    {
        $this->order(['total' => 20000, ...$changes])->assertUnprocessable()->assertJsonPath("errors.{$field}.0", $message);
    }

    public static function mistakes(): array
    {
        return [
            'nama kosong' => [['name' => ' '], 'name', 'Isi nama yang akan dipanggil barista.'],
            'nomor kosong' => [['phone' => ''], 'phone', 'Isi nomor WhatsApp supaya gerai bisa menghubungimu.'],
            'nomor rumah' => [['phone' => '031 8431855'], 'phone', 'Nomor WhatsApp belum benar. Contohnya 0812 3456 7890.'],
            'antar tanpa alamat' => [['method' => 'antar', 'area' => 'Genteng'], 'address', 'Isi alamat tujuan.'],
        ];
    }

    public function test_diantar_dibayar_qris_dan_ongkir_ikut_total(): void
    {
        $delivery = ['method' => 'antar', 'area' => 'Genteng', 'address' => 'Jl. Genteng Kali 12, pagar hijau', 'items' => [$this->item('aren-latte', 2)]];
        $this->order([...$delivery, 'payment' => 'kasir'])->assertJsonValidationErrorFor('payment');
        $order = $this->placed($delivery);
        $this->assertGreaterThan(0, $order->delivery_fee);
        $this->assertSame($order->subtotal + $order->delivery_fee, $order->total);
        $this->assertSame('Genteng', $order->area);
    }

    public function test_barista_mengejar_jam_siap_sedangkan_pembeli_melihat_jam_sampai(): void
    {
        $delivery = ['method' => 'antar', 'area' => 'Genteng', 'address' => 'Jl. Genteng Kali 12, pagar hijau', 'items' => [$this->item('aren-latte', 2)]];
        $now = $this->paid($delivery);
        $ride = (int) ceil($now->distance_km * 4) + 5;
        $this->assertSame($now->promised_at->addMinutes($ride)->toIso8601String(), $this->getJson("/api/pesanan/{$now->token}")->json('promisedAt'));

        // Minta sampai pukul 17.00, jadi harus selesai diracik sebelum kurir berangkat.
        $later = $this->paid([...$delivery, 'scheduledAt' => '2026-12-28 17:00']);
        $this->assertSame('2026-12-28 16:'.(60 - $ride), $later->promised_at->format('Y-m-d H:i'));
        $this->assertSame('2026-12-28T17:00:00+07:00', $this->getJson("/api/pesanan/{$later->token}")->json('promisedAt'));
    }

    public function test_pesan_dari_meja_lewat_kode_qr(): void
    {
        $table = $this->store()->tables()->where('name', '7')->firstOrFail();
        $this->getJson("/api/meja/{$table->token}")->assertOk()->assertJson(['name' => '7', 'store' => 'tunjungan']);
        $this->getJson('/api/meja/ngawur')->assertNotFound();

        $order = $this->placed(['method' => 'meja', 'table' => $table->token, 'phone' => null]);
        $this->assertSame(['7', 'meja'], [$order->table_name, $order->channel]);

        // Kode meja gerai lain, atau meja yang sudah dimatikan, tidak bisa dipakai.
        $this->order(['store' => 'g-walk', 'method' => 'meja', 'table' => $table->token])->assertJsonPath('errors.table.0', 'Pilih nomor mejamu dulu.');
        $table->update(['is_active' => false]);
        $this->order(['method' => 'meja', 'table' => $table->token])->assertJsonValidationErrorFor('table');
        $this->getJson("/api/meja/{$table->token}")->assertNotFound();
    }

    public function test_menu_yang_habis_menggagalkan_pesanan(): void
    {
        $this->product('aren-latte')->stops()->create(['store_id' => $this->store()->id, 'until' => now()->addHour()]);
        $this->order(['total' => 20000])->assertJsonPath('errors.pesanan.0', 'Aren Latte sedang habis di gerai ini.');
        $this->travel(61)->minutes();
        $this->order()->assertCreated();
    }

    public function test_voucher_sekali_pakai_dan_jatahnya_kembali_saat_batal(): void
    {
        $first = ['voucher' => 'KENALAN', 'items' => [$this->item('aren-latte', 2)]];
        $order = $this->placed($first);
        $this->assertSame([8000, 32000], [$order->voucher_discount, $order->total]);
        $this->quote($first)->assertJsonPath('voucherProblem', 'Hanya untuk pesanan pertama.');
        $this->quote($first, self::PHONE_B)->assertJsonPath('voucherProblem', null);

        $this->postJson("/api/pesanan/{$order->token}/batal")->assertOk()->assertJsonPath('status', 'batal');
        $this->quote($first)->assertJsonPath('voucherProblem', null);
    }

    public function test_kuota_voucher_habis(): void
    {
        Voucher::create(['code' => 'SATUSAJA', 'name' => 'Uji', 'kind' => 'nominal', 'amount' => 5000, 'quota' => 1, 'is_public' => false, 'is_active' => true]);
        $this->placed(['voucher' => 'SATUSAJA']);
        $this->quote(['voucher' => 'SATUSAJA'], self::PHONE_B)->assertJson(['voucherProblem' => 'Kuota voucher ini sudah habis.', 'voucherDiscount' => 0, 'total' => 20000]);
        $this->assertNotContains('SATUSAJA', array_column($this->getJson('/api/awal')->json('vouchers'), 'code'), 'Voucher rahasia tidak boleh ikut terkirim.');
    }

    public function test_pesanan_gratis_langsung_masuk_antrean(): void
    {
        Voucher::create(['code' => 'GRATIS', 'name' => 'Uji', 'kind' => 'persen', 'amount' => 100, 'is_public' => false, 'is_active' => true]);
        $order = $this->placed(['voucher' => 'GRATIS']);
        $this->assertSame([0, OrderStatus::Diterima, PaymentStatus::Lunas], [$order->total, $order->status, $order->payment_status]);
    }

    public function test_pesanan_yang_tidak_dibayar_ditutup_sendiri(): void
    {
        $qris = $this->placed();
        $cashier = $this->placed(['payment' => 'kasir'], self::PHONE_B);
        $this->travel(16)->minutes();
        $this->getJson("/api/pesanan/{$qris->token}")->assertJson(['status' => 'batal', 'cancelReason' => 'Tidak dibayar sampai batas waktu', 'paymentStatus' => 'belum']);
        $this->getJson("/api/pesanan/{$cashier->token}")->assertJsonPath('status', 'menunggu_bayar');
        $this->travel(45)->minutes();
        $this->getJson("/api/pesanan/{$cashier->token}")->assertJsonPath('status', 'batal');
    }

    public function test_pesanan_kasir_untuk_besok_tidak_ikut_ditutup_cron(): void
    {
        $order = $this->placed(['payment' => 'kasir', 'scheduledAt' => '2026-12-29 12:00']);
        $this->travelTo(CarbonImmutable::parse('2026-12-29 12:55'));
        $this->assertSame(0, app(OrderFlow::class)->closeUnpaid());
        $this->travel(10)->minutes();
        $this->assertSame(1, app(OrderFlow::class)->closeUnpaid());
        $this->assertSame(OrderStatus::Batal, $order->fresh()->status);
    }

    public function test_batal_setelah_dibayar_ditandai_perlu_dikembalikan(): void
    {
        $order = $this->paid();
        $this->postJson("/api/pesanan/{$order->token}/batal")->assertOk()->assertJson(['status' => 'batal', 'paymentStatus' => 'perlu_dikembalikan']);
    }

    public function test_pesanan_yang_sudah_diracik_tidak_bisa_dibatalkan_pembeli(): void
    {
        $order = $this->paid();
        app(OrderFlow::class)->advance($order);
        $this->postJson("/api/pesanan/{$order->token}/batal")->assertUnprocessable()->assertJsonValidationErrorFor('status');
        $this->assertSame(OrderStatus::Diracik, $order->fresh()->status);
    }

    public function test_pendapat_dibuka_setelah_selesai_dan_bisa_diperbaiki(): void
    {
        $order = $this->paid();
        $send = fn (array $data) => $this->postJson("/api/pesanan/{$order->token}/pendapat", $data);
        $send(['score' => 3])->assertJsonValidationErrorFor('score');
        foreach (range(1, 3) as $step) {
            app(OrderFlow::class)->advance($order);
        }
        $this->assertSame(OrderStatus::Selesai, $order->status);
        $send(['score' => 2, 'tags' => ['rasa'], 'message' => 'Kurang manis'])->assertOk()->assertJsonPath('feedback', 2);
        $send(['score' => 3])->assertOk();
        $send(['score' => 9])->assertUnprocessable();
        $send(['score' => 3, 'tags' => ['ngawur']])->assertUnprocessable();
        $this->assertSame(1, $order->feedback()->count());
    }

    public function test_riwayat_hanya_untuk_ponsel_pemesannya(): void
    {
        $order = $this->placed();
        $this->placed([], self::PHONE_B);
        $list = fn (array $headers) => array_column($this->getJson('/api/pesanan', $headers)->assertOk()->json('orders'), 'token');
        $this->assertSame([$order->token], $list(['X-Perangkat' => self::PHONE_A]));
        $this->assertSame([], $list([]));
        $this->assertSame([], $list(['X-Perangkat' => 'bukan-kunci']));
        $this->getJson("/api/pesanan/{$order->id}")->assertNotFound();
        $this->getJson("/api/pesanan/{$order->token}")->assertOk()->assertJsonMissingPath('member_id');
    }

    public function test_perkiraan_waktu_mengikuti_antrean(): void
    {
        $before = $this->quote()->json('wait');
        $this->paid(['items' => [$this->item('aren-latte', 8)]], self::PHONE_B);
        $after = $this->quote()->json('wait');
        $this->assertSame([[5, 8], [11, 15]], [$before, $after], 'Delapan minuman menambah enam menit untuk dua barista.');
        $this->assertSame(9, $this->quote(['store' => 'ptc', 'items' => [$this->item('suki-bowl')]])->json('wait.0'), 'Makanan paling cepat sembilan menit.');
    }

    public function test_pembayaran_contoh_mati_di_situs_resmi(): void
    {
        $order = $this->placed();
        config(['hoho.prototype' => false]);
        $this->postJson("/api/pesanan/{$order->token}/bayar-contoh")->assertNotFound();
        $this->postJson('/api/demo/papan', ['tokens' => [$order->token]])->assertNotFound();
        $this->assertSame(OrderStatus::MenungguBayar, $order->fresh()->status);
    }

    public function test_papan_demo_hanya_menampilkan_pesanan_yang_tokennya_dipegang(): void
    {
        $mine = $this->paid();
        $this->paid([], self::PHONE_B);
        $orders = $this->postJson('/api/demo/papan', ['tokens' => [$mine->token]])->assertOk()->json('orders');
        $this->assertSame([$mine->token], array_column($orders, 'token'));
        $this->postJson("/api/demo/pesanan/{$mine->token}", ['action' => 'maju'])->assertOk();
        $this->assertSame(OrderStatus::Diracik, $mine->fresh()->status);
        $this->postJson("/api/demo/pesanan/{$mine->token}", ['action' => 'batal'])->assertUnprocessable();
    }
}
