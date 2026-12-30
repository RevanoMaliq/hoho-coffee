<?php

namespace Tests\Feature;

use App\Models\GroupOrder;
use App\Models\Order;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PesanBarengTest extends TestCase
{
    private function send(string $method, string $path, array $data = [], string $phone = self::PHONE_A): TestResponse
    {
        return $this->json($method, "/api/bareng{$path}", $data, ['X-Perangkat' => $phone]);
    }

    private function open(): string
    {
        return $this->send('POST', '', ['store' => 'tunjungan', 'name' => 'Dewi', 'title' => 'Rapat sore'])->assertCreated()->json('token');
    }

    public function test_setiap_orang_mengisi_dari_ponselnya_lalu_satu_orang_membayar(): void
    {
        $token = $this->open();
        $this->send('POST', "/{$token}/ikut", ['name' => 'Raka'], self::PHONE_B)->assertOk();
        $this->send('PUT', "/{$token}/isi", ['items' => [$this->item('aren-latte', 2)], 'ready' => true])->assertOk();
        $view = $this->send('PUT', "/{$token}/isi", ['items' => [$this->item('matcha-milk', 2)], 'ready' => true], self::PHONE_B)->assertOk();
        $this->assertSame([['Dewi', true, false, 40000], ['Raka', false, true, 50000]], array_map(fn ($m) => [$m['name'], $m['host'], $m['me'], $m['total']], $view->json('members')));

        $order = $this->placed(['group' => $token, 'voucher' => 'BARENGAN', 'items' => [$this->item('aren-latte', 2, person: 'Dewi'), $this->item('matcha-milk', 2, person: 'Raka')]]);
        $this->assertTrue($order->is_group);
        $this->assertSame([90000, 9000, 81000], [$order->subtotal, $order->voucher_discount, $order->total]);
        $this->assertSame(['Dewi', 'Raka'], $order->items->pluck('person')->all());
        $this->send('GET', "/{$token}")->assertJson(['status' => 'dipesan', 'order' => $order->token]);

        // Yang sudah dipesan tidak bisa diisi atau dibayar lagi.
        $this->send('PUT', "/{$token}/isi", ['items' => []])->assertJsonValidationErrorFor('status');
        $this->order(['group' => $token])->assertJsonValidationErrorFor('group');
        $this->assertSame(1, Order::count());
    }

    public function test_kartu_tautan_di_whatsapp_menyebut_siapa_yang_mengajak(): void
    {
        $token = $this->open();
        $this->get("/bareng/{$token}")->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta property="og:title" content="Rapat sore | HOHO Coffee (prototipe)">', false)
            ->assertSee('<meta property="og:description" content="Dewi mengajakmu memesan dari HOHO Coffee Tunjungan. Pilih minumanmu di sini.">', false)
            ->assertSee('<meta property="og:url" content="'.url("/bareng/{$token}").'">', false);
        $this->get('/bareng/tidak-ada')->assertOk()->assertDontSee('mengajakmu');
    }

    public function test_hanya_pembuatnya_yang_mengunci_dan_membayar(): void
    {
        $token = $this->open();
        $this->send('PUT', "/{$token}/isi", ['items' => []], self::PHONE_B)->assertForbidden();
        $this->send('POST', "/{$token}/ikut", ['name' => 'Raka'], self::PHONE_B);
        $this->send('PUT', "/{$token}/kunci", ['locked' => true], self::PHONE_B)->assertForbidden();
        $this->order(['group' => $token], self::PHONE_B)->assertJsonPath('errors.group.0', 'Hanya yang membuat pesan bareng ini yang bisa membayarnya.');

        $this->send('PUT', "/{$token}/kunci", ['locked' => true])->assertJsonPath('status', 'terkunci');
        $this->send('PUT', "/{$token}/isi", ['items' => [$this->item('americano')]], self::PHONE_B)->assertJsonValidationErrorFor('status');
        $this->send('PUT', "/{$token}/kunci", ['locked' => false])->assertJsonPath('status', 'terbuka');
        $this->send('PUT', "/{$token}/isi", ['items' => [$this->item('americano')]], self::PHONE_B)->assertOk();
    }

    public function test_ikut_dua_kali_dari_ponsel_yang_sama_hanya_mengganti_nama(): void
    {
        $token = $this->open();
        $this->send('POST', "/{$token}/ikut", ['name' => 'Raka'], self::PHONE_B);
        $members = $this->send('POST', "/{$token}/ikut", ['name' => 'Raka P.'], self::PHONE_B)->json('members');
        $this->assertSame(['Dewi', 'Raka P.'], array_column($members, 'name'));
        $this->assertStringNotContainsString('key_hash', json_encode($members));
    }

    public function test_paling_banyak_dua_puluh_orang(): void
    {
        $token = $this->open();
        foreach (range(2, 20) as $i) {
            $this->send('POST', "/{$token}/ikut", ['name' => "Teman {$i}"], hash('sha256', "teman{$i}"))->assertOk();
        }
        $this->send('POST', "/{$token}/ikut", ['name' => 'Terlambat'], hash('sha256', 'terlambat'))->assertJsonPath('errors.name.0', 'Pesan bareng ini sudah penuh.');
        $this->assertSame(20, GroupOrder::sole()->members()->count());
    }

    public function test_butuh_kunci_ponsel(): void
    {
        $this->postJson('/api/bareng', ['store' => 'tunjungan', 'name' => 'Dewi'])->assertUnprocessable();
        $this->send('GET', '/tidak-ada')->assertNotFound();
    }
}
