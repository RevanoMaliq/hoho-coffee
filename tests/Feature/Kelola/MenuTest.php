<?php

namespace Tests\Feature\Kelola;

use App\Models\ActivityLog;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Models\Voucher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MenuTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    public function test_ubah_banyak_harga_sekaligus(): void
    {
        $latte = $this->product('aren-latte');
        $americano = $this->product('americano');
        $this->put('/kelola/menu/harga', ['harga' => [$latte->id => '23.000', $americano->id => '13000']])->assertSessionHas('kabar', '1 harga diperbarui dan langsung tampil di website.');
        $this->assertSame([23000, 'gerai'], [$latte->fresh()->price, $latte->fresh()->price_source]);
        $this->assertSame('gofood-2023', $americano->fresh()->price_source, 'Harga yang tidak disentuh belum dianggap pasti.');
        $this->assertTrue(ActivityLog::where('description', 'Aren Latte: Rp20.000 menjadi Rp23.000')->exists());
        $this->quote()->assertJsonPath('total', 23000);
        $this->put('/kelola/menu/harga', ['harga' => [$latte->id => '10']])->assertSessionHasErrors("harga.{$latte->id}");
    }

    public function test_menambah_menu_dengan_foto_lalu_menghapusnya(): void
    {
        Storage::fake('unggahan');
        $form = ['nama' => 'Klepon Latte', 'harga' => '27.000', 'kategori' => $this->product('aren-latte')->category_id, 'macam' => 'minuman', 'keterangan' => 'Espresso, susu, dan pandan', 'aktif' => 1, 'harga_pasti' => 1, 'pilihan' => [OptionGroup::firstWhere('slug', 'gula')->id]];
        $this->post('/kelola/menu', [...$form, 'foto' => UploadedFile::fake()->create('virus.php', 10, 'text/php')])->assertSessionHasErrors('foto');
        $this->post('/kelola/menu', [...$form, 'foto' => UploadedFile::fake()->image('klepon.jpg', 600, 600)])->assertRedirect('/kelola/menu');
        $product = $this->product('klepon-latte');
        Storage::disk('unggahan')->assertExists($product->photo_path);
        $this->assertSame(['gula'], $product->optionGroups->pluck('slug')->all());
        $this->get('/menu/klepon-latte')->assertOk()->assertSee('Rp27.000');

        // Nama yang sama tetap mendapat alamat sendiri.
        $this->post('/kelola/menu', $form)->assertSessionHasNoErrors();
        $this->assertSame('klepon-latte-2', Product::latest('id')->value('slug'));

        $this->delete('/kelola/menu/klepon-latte')->assertRedirect('/kelola/menu');
        $this->get('/menu/klepon-latte')->assertNotFound();
        $this->assertSoftDeleted($product);
    }

    public function test_pesanan_lama_tetap_utuh_setelah_menunya_dihapus(): void
    {
        $order = $this->paid();
        $this->delete('/kelola/menu/aren-latte');
        $this->getJson("/api/pesanan/{$order->token}")->assertOk()->assertJsonPath('items.0.name', 'Aren Latte');
        $this->get("/kelola/pesanan/{$order->token}")->assertOk()->assertSee('Aren Latte');
    }

    public function test_menyimpan_kelompok_pilihan(): void
    {
        $sugar = OptionGroup::with('options')->firstWhere('slug', 'gula');
        [$normal, $less, $none] = $sugar->options->all();
        $rows = [
            $normal->id => ['nama' => 'Normal', 'harga' => '0', 'aktif' => 1], $less->id => ['nama' => 'Separuh', 'harga' => '', 'pengaruh' => 'gula-kurang', 'aktif' => 1],
            'baru1' => ['nama' => 'Gula aren', 'harga' => '2.000', 'aktif' => 1], 'baru2' => ['nama' => ' ', 'harga' => ''],
        ];
        $this->put("/kelola/pilihan/{$sugar->id}", ['nama' => 'Gula', 'isi' => $rows, 'bawaan' => (string) $less->id])->assertSessionHasNoErrors()->assertRedirect('/kelola/pilihan');

        $options = $sugar->fresh()->options;
        $this->assertSame(['Normal', 'Separuh', 'Gula aren'], $options->pluck('name')->all());
        $this->assertSame([false, true, false], $options->pluck('is_default')->all());
        $this->assertSame(2000, $options->last()->price);
        $this->assertNull($none->fresh(), 'Yang dihapus dari formulir ikut terhapus.');
        $this->assertSame($less->id, $options[1]->id, 'Nomor pilihan lama tidak berubah, jadi keranjang yang tersimpan di ponsel tetap berlaku.');
    }

    public function test_kelompok_pilihan_tidak_boleh_kosong(): void
    {
        $sugar = OptionGroup::with('options')->firstWhere('slug', 'gula');
        $rows = $sugar->options->mapWithKeys(fn ($o) => [$o->id => ['nama' => $o->name, 'harga' => '0']])->all();
        $this->put("/kelola/pilihan/{$sugar->id}", ['nama' => 'Gula', 'isi' => $rows])->assertSessionHasErrors(['isi' => 'Paling sedikit satu pilihan harus aktif.']);
        $this->put("/kelola/pilihan/{$sugar->id}", ['nama' => 'Gula', 'isi' => []])->assertSessionHasErrors('isi');
        $this->assertCount(3, $sugar->fresh()->options);
    }

    public function test_voucher_baru_langsung_bisa_dipakai(): void
    {
        $form = ['kode' => 'hari kopi', 'nama' => 'Hari kopi', 'macam' => 'persen', 'nilai' => '50', 'paling_besar' => '15.000', 'belanja' => '20.000', 'tampil' => 1, 'aktif' => 1];
        $this->post('/kelola/voucher', $form)->assertSessionHasNoErrors();
        $this->quote(['voucher' => 'harikopi'])->assertJson(['voucherProblem' => null, 'voucherDiscount' => 10000]);
        $this->post('/kelola/voucher', $form)->assertSessionHasErrors('kode');
        $this->post('/kelola/voucher', [...$form, 'kode' => 'LEBIH', 'nilai' => '150'])->assertSessionHasErrors(['nilai' => 'Potongannya terlalu besar.']);
        $this->post('/kelola/voucher', [...$form, 'kode' => 'TERBALIK', 'dari' => '17:00', 'pukul_sampai' => '14:00'])->assertSessionHasErrors('pukul_sampai');
    }

    public function test_voucher_yang_pernah_dipakai_dimatikan_bukan_dihapus(): void
    {
        $this->placed(['voucher' => 'KENALAN', 'items' => [$this->item('aren-latte', 2)]]);
        [$used, $unused] = [Voucher::firstWhere('code', 'KENALAN'), Voucher::firstWhere('code', 'SOREADEM')];
        $this->delete("/kelola/voucher/{$used->id}");
        $this->delete("/kelola/voucher/{$unused->id}");
        $this->assertFalse($used->fresh()->is_active);
        $this->assertNull($unused->fresh());
    }
}
