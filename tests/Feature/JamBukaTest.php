<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\StoreClosure;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class JamBukaTest extends TestCase
{
    private function at(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse("2026-12-{$time}");
    }

    public function test_tutup_pukul_nol_berarti_tengah_malam_nanti(): void
    {
        $store = $this->store();
        $this->assertFalse($store->isOpenAt($this->at('28 09:59')));
        $this->assertTrue($store->isOpenAt($this->at('28 10:00')));
        $this->assertTrue($store->isOpenAt($this->at('28 23:59:59')));
        $this->assertFalse($store->isOpenAt($this->at('29 00:00')));
    }

    public function test_lewat_tengah_malam_masih_hari_kerja_kemarin(): void
    {
        $store = Store::factory()->open('16:00', '02:00')->create()->load('hours');
        $this->assertTrue($store->isOpenAt($this->at('29 01:30')));
        $this->assertSame('2026-12-28', $store->businessDay($this->at('29 01:30'))->toDateString());
        $this->assertSame('2026-12-29', $store->businessDay($this->at('29 03:00'))->toDateString());
        $this->assertFalse($store->isOpenAt($this->at('29 02:00')));
    }

    public function test_libur_satu_gerai_dan_libur_semua_gerai(): void
    {
        [$tunjungan, $gwalk] = [$this->store(), $this->store('g-walk')];
        StoreClosure::create(['store_id' => $tunjungan->id, 'date' => '2026-12-29']);
        StoreClosure::create(['store_id' => null, 'date' => '2026-12-31', 'reason' => 'Malam tahun baru']);

        $this->assertFalse($tunjungan->isOpenAt($this->at('29 13:00')));
        $this->assertTrue($gwalk->isOpenAt($this->at('29 13:00')));
        $this->assertFalse($gwalk->isOpenAt($this->at('31 13:00')));
        $this->assertTrue($tunjungan->isOpenAt($this->at('30 13:00')));
    }

    public function test_libur_tidak_memotong_jam_kerja_hari_sebelumnya(): void
    {
        $store = Store::factory()->open('16:00', '02:00')->create()->load('hours');
        StoreClosure::create(['store_id' => $store->id, 'date' => '2026-12-29']);
        $this->assertTrue($store->isOpenAt($this->at('29 01:00')), 'Jam kerja hari Senin baru selesai Selasa pukul 02.00.');
        $this->assertFalse($store->isOpenAt($this->at('30 01:00')), 'Selasa libur, jadi Rabu dini hari ikut tutup.');
    }

    public function test_keterangan_buka_mengikuti_waktu(): void
    {
        $text = function (string $time) {
            $this->travelTo($this->at($time));

            return $this->store()->statusNow()['text'];
        };
        $this->assertSame('Tutup, buka pukul 10.00', $text('28 08:00'));
        $this->assertSame('Buka sampai 00.00', $text('28 12:00'));
        $this->assertSame('Tutup, buka pukul 10.00', $text('29 00:30'));

        StoreClosure::create(['store_id' => null, 'date' => '2026-12-29']);
        $this->assertSame('Tutup, buka besok pukul 10.00', $text('29 12:00'));
        StoreClosure::create(['store_id' => null, 'date' => '2026-12-30']);
        $this->assertSame('Tutup, buka Kamis pukul 10.00', $text('29 12:00'));
    }

    public function test_jam_seminggu_dirapatkan(): void
    {
        $store = $this->store();
        $this->assertSame([['days' => 'Setiap hari', 'text' => '10.00 sampai 00.00']], $store->weeklyHours());

        $store->hours()->where('weekday', 7)->update(['is_closed' => true]);
        $store->hours()->whereIn('weekday', [5, 6])->update(['closes_at' => '02:00']);
        $this->assertSame([
            ['days' => 'Senin sampai Kamis', 'text' => '10.00 sampai 00.00'],
            ['days' => 'Jumat sampai Sabtu', 'text' => '10.00 sampai 02.00'],
            ['days' => 'Minggu', 'text' => 'Tutup'],
        ], $store->load('hours')->weeklyHours());
    }

    public function test_jeda_menutup_pesanan_lalu_terbuka_sendiri(): void
    {
        $store = $this->store();
        $store->update(['paused_until' => now()->addMinutes(15)]);
        $this->assertFalse($store->takesOrdersNow());
        $this->travel(16)->minutes();
        $this->assertTrue($store->takesOrdersNow());
    }
}
