<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Feedback;
use App\Models\Member;
use App\Models\Product;
use App\Models\Store;
use App\Models\Voucher;
use App\Support\Period;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Saran singkat dari data penjualan. Setiap saran menyebut angkanya dan membawa satu tombol,
 * supaya pemilik tidak perlu menafsirkan grafik sendiri.
 */
class Insights
{
    /** Pelanggan dianggap lama tidak datang setelah sekian hari. */
    public const AWAY_DAYS = 21;

    public function __construct(private readonly SalesReport $report) {}

    /** @return list<array{icon: string, title: string, text: string, url: string, action: string}> */
    public function for(?int $storeId, int $limit = 4): array
    {
        $month = Period::last(28);

        return array_slice(array_values(array_filter([
            $this->unhappy($storeId), $this->quietHours($month, $storeId), $this->away($storeId), $this->pair($month, $storeId),
            $this->unconfirmedPrices(), $this->slowSellers($month, $storeId), $this->incompleteStores(),
        ])), 0, $limit);
    }

    /** Pembeli yang pernah memesan paling sedikit tiga kali, tetapi sudah lama tidak kembali. */
    public static function awayMembers(?int $storeId = null): Builder
    {
        $visits = fn ($q) => $q->where('status', OrderStatus::Selesai)->when($storeId, fn ($q) => $q->where('store_id', $storeId));

        return Member::query()->whereHas('orders', $visits, '>=', 3)
            ->whereDoesntHave('orders', fn ($q) => $visits($q)->where('day', '>', now()->subDays(self::AWAY_DAYS)->toDateString()));
    }

    /** @return array{icon: string, title: string, text: string, url: string, action: string}|null */
    private function quietHours(Period $period, ?int $storeId): ?array
    {
        ['hours' => $hours, 'rows' => $rows] = $this->report->week($period, $storeId);
        $middle = array_slice($hours, 1, -2);
        if (count($middle) < 5) {
            return null;
        }
        $average = fn (int $hour) => array_sum(array_column($rows, $hour)) / 7;
        $overall = array_sum(array_map($average, $middle)) / count($middle);
        $quietest = null;
        for ($i = 0; $i < count($middle) - 1; $i++) {
            $value = ($average($middle[$i]) + $average($middle[$i + 1])) / 2;
            if ($quietest === null || $value < $quietest['value']) {
                $quietest = ['from' => $middle[$i], 'to' => ($middle[$i + 1] + 1) % 24, 'value' => $value];
            }
        }
        if ($overall <= 0 || $quietest['value'] > $overall * 0.85) {
            return null;
        }
        $from = sprintf('%02d:00', $quietest['from']);
        $to = sprintf('%02d:00', $quietest['to']);
        $less = (int) round((1 - $quietest['value'] / $overall) * 100);
        $running = Voucher::query()->running()->whereNotNull('from_time')->where('from_time', '<=', $from)->where('to_time', '>=', $to)->first();

        return [
            'icon' => 'jam', 'title' => 'Pukul '.jam($from).' sampai '.jam($to).' paling sepi',
            'text' => "Pesanannya {$less}% di bawah jam lain. ".($running ? "Voucher {$running->code} sedang berjalan di jam ini." : 'Voucher yang hanya berlaku di jam itu bisa mengisinya.'),
            'url' => $running ? route('kelola.voucher.ubah', $running) : route('kelola.voucher.tambah', ['nama' => 'Voucher jam sepi', 'dari' => $from, 'pukul_sampai' => $to]),
            'action' => $running ? "Atur {$running->code}" : 'Buat voucher jam sepi',
        ];
    }

    /** @return array{icon: string, title: string, text: string, url: string, action: string}|null */
    private function away(?int $storeId): ?array
    {
        $count = self::awayMembers($storeId)->count();

        return $count < 3 ? null : [
            'icon' => 'orang', 'title' => angka($count).' pelanggan lama tidak datang',
            'text' => 'Mereka pernah memesan tiga kali atau lebih, lalu berhenti lebih dari '.self::AWAY_DAYS.' hari.',
            'url' => route('kelola.pelanggan', ['saring' => 'lama']), 'action' => 'Lihat daftarnya',
        ];
    }

    /** @return array{icon: string, title: string, text: string, url: string, action: string}|null */
    private function pair(Period $period, ?int $storeId): ?array
    {
        $pair = $this->report->pairs($period, $storeId, 1)->first();

        return ! $pair || $pair['count'] < 8 ? null : [
            'icon' => 'tas', 'title' => implode(' dan ', $pair['names']).' sering dibeli bersama',
            'text' => "Ada di {$pair['count']} pesanan yang sama dalam {$period->days()} hari. Cocok dijadikan paket.",
            'url' => route('kelola.voucher.tambah', ['nama' => 'Paket '.implode(' + ', $pair['names'])]), 'action' => 'Buat voucher paket',
        ];
    }

    /** @return array{icon: string, title: string, text: string, url: string, action: string}|null */
    private function unhappy(?int $storeId): ?array
    {
        $count = Feedback::query()->where('score', 1)->where('created_at', '>=', now()->subDays(7))->when($storeId, fn ($q) => $q->where('store_id', $storeId))->count();

        return $count < 2 ? null : [
            'icon' => 'pesan', 'title' => "{$count} pembeli kurang puas minggu ini", 'text' => 'Pendapat ini hanya terlihat di panel, belum sampai ke Google Maps.',
            'url' => route('kelola.pendapat', ['nilai' => 1]), 'action' => 'Baca pendapatnya',
        ];
    }

    /** @return array{icon: string, title: string, text: string, url: string, action: string}|null */
    private function unconfirmedPrices(): ?array
    {
        $count = Product::query()->where('is_active', true)->where('price_source', '!=', 'gerai')->count();

        return ! $count ? null : [
            'icon' => 'info', 'title' => "{$count} harga belum dipastikan", 'text' => 'Pembeli melihat keterangan bahwa harganya mungkin sudah berubah.',
            'url' => route('kelola.menu.index', ['saring' => 'belum-pasti']), 'action' => 'Periksa harga',
        ];
    }

    /** @return array{icon: string, title: string, text: string, url: string, action: string}|null */
    private function slowSellers(Period $period, ?int $storeId): ?array
    {
        $sold = $this->report->products($period, $storeId, 1000)->pluck('quantity', 'name');
        $slow = Product::query()->active()->where('created_at', '<', CarbonImmutable::now()->subDays(14))->pluck('name')->filter(fn (string $name) => ($sold[$name] ?? 0) < 4);

        return $slow->count() < 2 || $sold->sum() < 200 ? null : [
            'icon' => 'gelas', 'title' => "{$slow->count()} menu hampir tidak terjual", 'text' => $slow->take(3)->implode(', ')." terjual kurang dari 4 kali dalam {$period->days()} hari.",
            'url' => route('kelola.laporan', $period->query()), 'action' => 'Buka laporan',
        ];
    }

    /** @return array{icon: string, title: string, text: string, url: string, action: string}|null */
    private function incompleteStores(): ?array
    {
        $store = Store::query()->active()->whereNotNull('data_note')->first();

        return ! $store ? null : [
            'icon' => 'pin', 'title' => "Data gerai {$store->name} belum lengkap", 'text' => $store->data_note, 'url' => route('kelola.gerai.ubah', $store), 'action' => 'Lengkapi',
        ];
    }
}
