<?php

namespace Tests\Feature;

use App\Enums\OrderMethod;
use App\Enums\OrderStatus;
use App\Models\Member;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreClosure;
use App\Services\Catalog;
use App\Services\Pricing;
use App\Services\Slots;
use App\Services\WaitTime;
use App\Support\Surabaya;
use Carbon\CarbonImmutable;
use Tests\TestCase;

/**
 * Harga dan jam buka dihitung di dua tempat: di ponsel supaya langsung terlihat, dan di server supaya tidak bisa diakali.
 * Uji ini menulis contoh soal dan jawaban server ke tests/fixtures/hitung.json. Pasangannya, tests/kesamaan.mjs,
 * mengerjakan soal yang sama dengan kode ponsel. Setelah aturan diubah: PERBARUI=1 php artisan test --filter=Kesamaan && npm run uji
 */
class KesamaanTest extends TestCase
{
    private const FILE = __DIR__.'/../fixtures/hitung.json';

    public function test_jawaban_server_sama_dengan_berkas_contoh(): void
    {
        mt_srand(2026);
        Order::factory()->create(['store_id' => $this->store()->id, 'status' => OrderStatus::Diterima, 'drink_count' => 5]);
        $this->product('jasuke')->stops()->create(['store_id' => $this->store('g-walk')->id, 'until' => null]);
        Store::factory()->open('16:00', '02:00')->create(['id' => 4, 'slug' => 'larut', 'letter' => 'L', 'name' => 'Larut', 'sort' => 9, 'has_delivery' => false]);
        $this->store('ptc')->hours()->whereIn('weekday', [2, 3])->update(['is_closed' => true]);
        StoreClosure::create(['store_id' => $this->store('g-walk')->id, 'date' => '2026-12-29']);
        StoreClosure::create(['store_id' => null, 'date' => '2027-01-01']);
        // Libur panjang, supaya tulisan "buka tanggal sekian" ikut diuji.
        $long = Store::factory()->open('09:00', '17:00')->create(['id' => 5, 'slug' => 'renovasi', 'letter' => 'R', 'name' => 'Renovasi', 'sort' => 10]);
        foreach (range(28, 37) as $day) {
            StoreClosure::create(['store_id' => $long->id, 'date' => CarbonImmutable::parse('2026-12-01')->addDays($day - 1)->toDateString()]);
        }

        $data = ['katalog' => app(Catalog::class)->payload(), 'hitungan' => $this->quotes(160), 'jam' => $this->hours(90)];
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
        if (getenv('PERBARUI')) {
            file_put_contents(self::FILE, $json);
        }
        $this->assertFileExists(self::FILE, 'Buat dulu dengan PERBARUI=1 php artisan test --filter=Kesamaan');
        $this->assertSame(json_decode(file_get_contents(self::FILE), true), json_decode($json, true), 'Aturan di server berubah. Baca keterangan di atas kelas ini.');
    }

    /** @return list<array<string, mixed>> */
    private function quotes(int $count): array
    {
        $products = Product::query()->active()->with('optionGroups.options')->get();
        $stores = Store::query()->active()->with('hours')->get();
        $times = ['13:59', '14:00', '17:00', '17:01', '10:00', '23:30'];
        $cases = [];
        for ($i = 0; $i < $count; $i++) {
            $store = $stores[mt_rand(0, $stores->count() - 1)];
            $method = OrderMethod::cases()[mt_rand(0, 2)];
            $items = [];
            for ($n = mt_rand(1, 4); $n > 0; $n--) {
                $product = $products[mt_rand(0, $products->count() - 1)];
                $choices = $product->optionGroups->flatMap->options->pluck('id')->all();
                $options = [];
                for ($o = mt_rand(0, 6); $o > 0 && $choices; $o--) {
                    $options[] = mt_rand(1, 12) === 1 ? mt_rand(1, 40) : $choices[mt_rand(0, count($choices) - 1)];
                }
                $items[] = ['product' => $product->id, 'quantity' => mt_rand(1, 3), 'options' => $options];
            }
            $at = CarbonImmutable::parse('2026-12-28 '.($times[$i % 12] ?? sprintf('%02d:%02d', mt_rand(10, 23), mt_rand(0, 59))));
            $code = [null, 'KENALAN', 'SOREADEM', 'BARENGAN', 'ANTARGRATIS'][mt_rand(0, 4)];
            $area = mt_rand(1, 6) === 1 ? null : array_keys(Surabaya::AREAS)[mt_rand(0, count(Surabaya::AREAS) - 1)];
            [$rewards, $useReward, $isGroup] = [mt_rand(0, 2), mt_rand(0, 1) === 1, mt_rand(0, 1) === 1];

            $quote = app(Pricing::class)->quote($store, $method, $items, new Member(['rewards' => $rewards]), $code, $useReward, ['area' => $area], $at, $isGroup);
            $cases[] = [
                'soal' => ['store' => $store->slug, 'method' => $method->value, 'items' => $items, 'voucher' => $code, 'rewards' => $rewards, 'useReward' => $useReward, 'isGroup' => $isGroup, 'area' => $area, 'at' => $at->toIso8601String()],
                'jawab' => [...$quote->toArray(), 'problems' => array_column($quote->problems, 'message'), 'drinks' => $quote->drinks(), 'items' => $quote->items(), 'wait' => app(WaitTime::class)->forQuote($quote)],
            ];
        }

        return $cases;
    }

    /** @return list<array<string, mixed>> "pilihan" berisi waktu yang diterima server, dalam menit sejak awal hari itu */
    private function hours(int $count): array
    {
        $stores = Store::query()->active()->with('hours')->get();
        $edges = ['2026-12-28 09:59', '2026-12-28 10:00', '2026-12-28 23:59', '2026-12-29 00:00', '2026-12-29 01:59', '2026-12-29 02:00', '2026-12-31 23:20', '2027-01-01 00:30'];
        $cases = [];
        for ($i = 0; $i < $count; $i++) {
            $store = $stores[$i % $stores->count()];
            $now = CarbonImmutable::parse($edges[$i] ?? '2026-12-28')->addMinutes(isset($edges[$i]) ? 0 : mt_rand(0, 6 * 1440));
            $this->travelTo($now);
            $status = $store->statusNow();
            $slots = [];
            for ($minute = 0; $minute < 3 * 1440; $minute += 15) {
                if (app(Slots::class)->accepts($store, $now->startOfDay()->addMinutes($minute))) {
                    $slots[] = $minute;
                }
            }
            $cases[] = ['gerai' => $store->slug, 'sekarang' => $now->toIso8601String(), 'buka' => $status['open'], 'tulisan' => $status['text'], 'pilihan' => $slots];
        }
        $this->travelTo(CarbonImmutable::parse('2026-12-28 13:00'));

        return $cases;
    }
}
