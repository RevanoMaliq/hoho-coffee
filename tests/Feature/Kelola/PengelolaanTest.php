<?php

namespace Tests\Feature\Kelola;

use App\Models\Store;
use App\Models\StoreClosure;
use App\Support\Settings;
use Tests\TestCase;

class PengelolaanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->owner());
    }

    /** @return array<string, mixed> */
    private function form(array $changes = []): array
    {
        $hours = array_fill_keys(array_keys(Store::WEEKDAYS), ['buka' => '10:00', 'tutup' => '00:00']);

        return ['nama' => 'Merr', 'huruf' => 'm', 'alamat' => 'Jl. Dr. Ir. H. Soekarno 1', 'whatsapp' => '0812 0000 0001', 'barista' => 2, 'jam' => $hours, 'antar' => 1, 'meja' => 1, 'aktif' => 1, ...$changes];
    }

    public function test_gerai_baru_langsung_tampil_dan_bisa_dipesan(): void
    {
        $this->post('/kelola/gerai', $this->form())->assertSessionHasNoErrors()->assertRedirect('/kelola/gerai');
        $store = $this->store('merr');
        $this->assertSame(['M', '6281200000001'], [$store->letter, $store->phone]);
        $this->get('/gerai/merr')->assertOk();
        $this->assertSame('M-001', $this->placed(['store' => 'merr'])->label());
    }

    public function test_isian_gerai_diperiksa(): void
    {
        $hours = $this->form()['jam'];
        $this->post('/kelola/gerai', $this->form(['huruf' => 'T']))->assertSessionHasErrors(['huruf' => 'Awalan ini sudah dipakai gerai lain.']);
        $this->post('/kelola/gerai', $this->form(['whatsapp' => '031 8431855']))->assertSessionHasErrors('whatsapp');
        $this->post('/kelola/gerai', $this->form(['peta' => 'javascript:alert(1)']))->assertSessionHasErrors('peta');
        $this->post('/kelola/gerai', $this->form(['jam' => [3 => ['buka' => '10:00', 'tutup' => '']] + $hours]))->assertSessionHasErrors(['jam.3' => 'Isi jam buka dan jam tutup hari Rabu, atau centang libur.']);
        $this->post('/kelola/gerai', $this->form(['jam' => [3 => ['libur' => 1]] + $hours]))->assertSessionHasNoErrors();
        $this->assertNull($this->store('merr')->hoursOn(now()->addDays(2)));
    }

    public function test_libur_beberapa_hari_menutup_semua_gerai(): void
    {
        $this->post('/kelola/libur', ['mulai' => '2026-12-31', 'sampai' => '2027-01-02', 'alasan' => 'Tahun baru'])->assertSessionHasNoErrors();
        $this->assertSame(3, StoreClosure::count());
        $this->travelTo('2027-01-01 13:00');
        $this->order()->assertJsonValidationErrorFor('scheduledAt');
        $this->delete('/kelola/libur/'.StoreClosure::firstWhere('date', '2027-01-01')->id)->assertRedirect();
        $this->order()->assertCreated();
        $this->post('/kelola/libur', ['mulai' => '2026-12-01'])->assertSessionHasErrors('mulai');
        $this->post('/kelola/libur', ['mulai' => '2027-02-01', 'sampai' => '2027-06-01'])->assertSessionHasErrors('sampai');
    }

    public function test_mengganti_kode_qr_meja_mematikan_stiker_lama(): void
    {
        $table = $this->store()->tables()->first();
        $old = $table->token;
        $this->put("/kelola/meja/{$table->id}", ['kode_baru' => 1])->assertRedirect();
        $this->getJson("/api/meja/{$old}")->assertNotFound();
        $this->getJson("/api/meja/{$table->fresh()->token}")->assertOk();

        $this->post('/kelola/gerai/ptc/meja', ['dari' => 1, 'sampai' => 3])->assertSessionHas('kabar', '3 meja ditambahkan.');
        $this->post('/kelola/gerai/ptc/meja', ['dari' => 1, 'sampai' => 3])->assertSessionHas('kabar', 'Semua nomor itu sudah ada.');
        $this->get('/kelola/gerai/ptc/meja/cetak')->assertOk()->assertSee('Meja');
    }

    public function test_aturan_diperiksa_lalu_langsung_berlaku(): void
    {
        $rules = [...array_map('strval', Settings::DEFAULTS), 'reward_max' => '30.000', 'delivery_base' => '9.000'];
        $this->put('/kelola/aturan', [...$rules, 'card_windows' => 99])->assertSessionHasErrors('card_windows');
        $this->put('/kelola/aturan', $rules)->assertSessionHasNoErrors();
        $this->getJson('/api/awal')->assertJsonPath('settings.reward_max', 30000)->assertJsonPath('settings.delivery_base', 9000)->assertJsonMissingPath('settings.app_commission');
    }

    public function test_pengumuman_ditambah_dan_dihapus(): void
    {
        $this->post('/kelola/pengumuman', ['pesan' => 'Musik langsung malam ini', 'mulai' => '2026-12-28', 'sampai' => '2026-12-28', 'aktif' => 1])->assertSessionHasNoErrors();
        $id = $this->getJson('/api/awal')->assertJsonPath('announcements.0.message', 'Musik langsung malam ini')->json('announcements.0.id');
        $this->delete("/kelola/pengumuman/{$id}")->assertRedirect();
        $this->getJson('/api/awal')->assertJsonPath('announcements', []);
    }
}
