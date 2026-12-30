<?php

namespace Tests\Feature;

use App\Models\Product;
use Tests\TestCase;

class GambarTest extends TestCase
{
    /** @return array<string, list<int>> */
    private function list(): array
    {
        return json_decode(file_get_contents(resource_path('app/art/gambar.json')), true);
    }

    public function test_setiap_gambar_di_daftar_ada_berkasnya(): void
    {
        foreach ($this->list() as $name => $widths) {
            foreach ($widths as $width) {
                $this->assertFileExists(public_path("gambar/3d/{$name}-{$width}.webp"));
            }
        }
    }

    public function test_setiap_menu_punya_gambar(): void
    {
        $list = $this->list();
        foreach (Product::all() as $product) {
            $this->assertArrayHasKey($product->kind === 'makanan' ? $product->art : "{$product->art}-es2", $list, $product->name);
        }
    }

    public function test_gambar_halaman_depan_mengikuti_jam_buka(): void
    {
        // Pukul 09.00 dan 02.00 gerai tutup, jadi yang dipakai suasana siang seperti setelah buka.
        foreach (['02:00' => 'siang', '09:00' => 'siang', '11:00' => 'siang', '16:00' => 'sore', '20:00' => 'malam'] as $time => $phase) {
            $this->travelTo("2026-12-30 {$time}:00");
            $this->get('/')->assertOk()->assertSee("gerai-{$phase}-tegak", false)->assertSee("gerai-{$phase}-lebar", false);
        }
    }

    public function test_gambar_tautan_yang_dibagikan_ada(): void
    {
        preg_match('/og:image" content="([^"]+)"/', $this->get('/')->getContent(), $match);
        $this->assertFileExists(public_path(parse_url($match[1], PHP_URL_PATH)));
    }
}
