<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HalamanTest extends TestCase
{
    #[DataProvider('pages')]
    public function test_halaman_pembeli_terbuka(string $url, string $text): void
    {
        $this->get($url)->assertOk()->assertSee($text)->assertSee('id="awal"', false);
    }

    public function test_halaman_depan_terbaca_tanpa_javascript(): void
    {
        $page = $this->get('/')->getContent();
        $this->assertStringContainsString('HOme away from HOme', strip_tags($page));
        foreach (['/pesan', '/menu', '/gerai/tunjungan'] as $link) {
            $this->assertStringContainsString('href="'.url($link).'"', $page);
        }
    }

    public static function pages(): array
    {
        return [
            ['/', 'Pesan sekarang'], ['/pesan', 'Sering disebut pengunjung'], ['/menu', 'Aren Latte'], ['/menu/aren-latte', 'Rp20.000'], ['/gerai', 'Jl. Tunjungan No. 72'], ['/gerai/g-walk', 'Lidah Kulon'],
            ['/catatan', 'Asal data'], ['/privasi', 'Privasi'], ['/keranjang', 'HOHO'], ['/pesanan', 'HOHO'], ['/kartu', 'HOHO'], ['/bareng', 'HOHO'], ['/demo', 'HOHO'],
        ];
    }

    public function test_kalimat_halaman_depan_mengikuti_gerai_yang_aktif(): void
    {
        $this->get('/')->assertSee('di tiga gerai di Surabaya')->assertSee('Tunjungan, G-Walk, dan PTC')->assertSee('Di gerai Tunjungan ada dua lantai');

        Store::firstWhere('slug', 'ptc')->update(['is_active' => false]);
        Store::firstWhere('slug', 'tunjungan')->update(['features' => []]);
        $this->get('/')->assertSee('di dua gerai di Surabaya')->assertSee('Tunjungan dan G-Walk')->assertDontSee('PTC')->assertDontSee('Di gerai Tunjungan ada');
    }

    public function test_data_awal_lengkap_dan_tanpa_akun_contoh(): void
    {
        $this->assertSame([3, 33, 0], [Store::count(), Product::count(), User::count()], 'Akun contoh hanya boleh dibuat saat APP_ENV=local.');
    }

    public function test_alamat_yang_tidak_ada_atau_disembunyikan(): void
    {
        $this->product('americano')->update(['is_active' => false]);
        $this->store('ptc')->update(['is_active' => false]);
        foreach (['/menu/americano', '/gerai/ptc', '/ngawur', '/menu/tidak-ada'] as $url) {
            $this->get($url)->assertNotFound();
        }
        $catalog = $this->getJson('/api/awal')->json();
        $this->assertNotContains('americano', array_column($catalog['products'], 'slug'));
        $this->assertSame(['tunjungan', 'g-walk'], array_column($catalog['stores'], 'slug'));
    }

    public function test_prototipe_ditolak_mesin_pencari_dan_mengaku_bukan_situs_resmi(): void
    {
        $this->get('/')->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('noindex', false)->assertDontSee('application/ld+json', false);
        $this->get('/robots.txt')->assertSee('Disallow: /');
        $this->getJson('/manifest.webmanifest')->assertJsonPath('name', 'HOHO Coffee (prototipe)')->assertJsonPath('start_url', '/pesan?dari=layar-utama');
        $this->assertTrue($this->getJson('/api/awal')->json('prototype'));
    }

    public function test_situs_resmi_terbuka_untuk_mesin_pencari_kecuali_halaman_pribadi(): void
    {
        config(['hoho.prototype' => false]);
        $this->get('/')->assertHeaderMissing('X-Robots-Tag')->assertSee('application/ld+json', false)->assertSee('CafeOrCoffeeShop', false);
        $this->get('/pesanan')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/robots.txt')->assertSee('Disallow: /kelola')->assertSee('Sitemap:');
        $sitemap = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')->getContent();
        $this->assertNotFalse(simplexml_load_string($sitemap));
        $this->assertStringContainsString('/menu/aren-latte', $sitemap);
        $this->assertStringContainsString('/pesan<', $sitemap);
    }

    public function test_kepala_keamanan_terpasang(): void
    {
        $response = $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertStringContainsString("default-src 'self'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('no-store', $this->get('/kelola/masuk')->headers->get('Cache-Control'));
    }

    public function test_menu_dikirim_ulang_hanya_kalau_berubah(): void
    {
        $etag = $this->getJson('/api/awal')->assertOk()->headers->get('ETag');
        $this->getJson('/api/awal', ['If-None-Match' => $etag])->assertStatus(304);
        $this->product('aren-latte')->update(['price' => 21000]);
        $this->getJson('/api/awal', ['If-None-Match' => $etag])->assertOk();
    }

    public function test_pengumuman_tampil_hanya_di_tanggalnya(): void
    {
        Announcement::create(['store_id' => $this->store()->id, 'message' => 'Lantai dua dipakai acara', 'starts_on' => '2026-12-29', 'ends_on' => '2026-12-29', 'is_active' => true]);
        $shown = fn () => array_column($this->getJson('/api/awal')->json('announcements'), 'message');
        $this->assertSame([], $shown());
        $this->travel(1)->days();
        $this->assertSame(['Lantai dua dipakai acara'], $shown());
        $this->travel(1)->days();
        $this->assertSame([], $shown());
    }

    public function test_nama_menu_berisi_kode_tidak_dijalankan(): void
    {
        $this->product('aren-latte')->update(['name' => 'Kopi </script><script>alert(1)</script>']);
        foreach (['/', '/menu', '/menu/aren-latte'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('<script>alert(1)', false);
        }
    }
}
