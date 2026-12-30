<?php

namespace App\Http\Controllers\Kelola;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\GroupOrder;
use App\Models\Member;
use App\Models\Order;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    /** Tulisan yang dipakai di formulir, pesan kesalahan, dan riwayat. */
    public const LABELS = [
        'card_windows' => 'Jumlah lampu di kartu', 'reward_max' => 'Harga minuman gratis paling tinggi',
        'prep_minutes' => 'Waktu dasar tiap pesanan', 'drink_seconds' => 'Waktu meracik satu minuman', 'food_minutes' => 'Waktu paling cepat bila ada makanan',
        'slot_minutes' => 'Jarak pilihan waktu', 'days_ahead' => 'Bisa memesan untuk berapa hari ke depan', 'unpaid_minutes' => 'Batas waktu membayar QRIS',
        'delivery_radius' => 'Jarak antar paling jauh', 'delivery_base' => 'Ongkir awal', 'delivery_base_km' => 'Ongkir awal berlaku sampai', 'delivery_per_km' => 'Tambahan tiap kilometer',
        'delivery_min' => 'Belanja paling sedikit untuk diantar', 'delivery_minutes_per_km' => 'Waktu perjalanan tiap kilometer',
        'app_commission' => 'Komisi aplikasi pesan antar', 'price_note' => 'Keterangan harga',
    ];

    public function edit(Settings $settings): View
    {
        return view('kelola.pengaturan', ['settings' => $settings->all(), 'labels' => self::LABELS, 'demo' => ['orders' => Order::query()->where('is_demo', true)->count(), 'members' => Member::query()->where('is_demo', true)->count()]]);
    }

    public function update(Request $request, Settings $settings): RedirectResponse
    {
        $money = ['reward_max', 'delivery_base', 'delivery_per_km', 'delivery_min'];
        $request->merge(collect($money)->mapWithKeys(fn ($key) => [$key => is_string($request->input($key)) ? preg_replace('/\D/', '', $request->input($key)) : null])->all());
        $data = $request->validate([
            'card_windows' => ['required', 'integer', 'between:4,12'], 'reward_max' => ['required', 'integer', 'between:0,200000'],
            'prep_minutes' => ['required', 'integer', 'between:0,60'], 'drink_seconds' => ['required', 'integer', 'between:10,900'], 'food_minutes' => ['required', 'integer', 'between:0,90'],
            'slot_minutes' => ['required', 'integer', Rule::in([10, 15, 20, 30, 60])], 'days_ahead' => ['required', 'integer', 'between:0,7'], 'unpaid_minutes' => ['required', 'integer', 'between:5,120'],
            'delivery_radius' => ['required', 'integer', 'between:1,30'], 'delivery_base' => ['required', 'integer', 'between:0,200000'], 'delivery_base_km' => ['required', 'integer', 'between:0,30'],
            'delivery_per_km' => ['required', 'integer', 'between:0,50000'], 'delivery_min' => ['required', 'integer', 'between:0,1000000'], 'delivery_minutes_per_km' => ['required', 'integer', 'between:1,20'],
            'app_commission' => ['required', 'integer', 'between:0,50'], 'price_note' => ['nullable', 'string', 'max:200'],
        ], [], array_map('mb_strtolower', self::LABELS));
        $values = collect($data)->map(fn ($value, $key) => $key === 'price_note' ? (string) $value : (int) $value)->all();
        $changes = array_filter($values, fn ($value, $key) => $value !== $settings->get($key), ARRAY_FILTER_USE_BOTH);
        $settings->put($values);
        if ($changes) {
            ActivityLog::record('pengaturan.ubah', 'Mengubah aturan: '.mb_strtolower(implode(', ', array_map(fn ($key) => self::LABELS[$key], array_keys($changes)))), null, $changes);
        }

        return back()->with('kabar', 'Aturan disimpan dan langsung berlaku di website.');
    }

    /** Menghapus pesanan dan pelanggan contoh sebelum website dipakai sungguhan. */
    public function clearDemo(): RedirectResponse
    {
        GroupOrder::query()->delete();
        $count = Order::query()->where('is_demo', true)->delete();
        Member::query()->where('is_demo', true)->delete();
        ActivityLog::record('pengaturan.contoh', 'Menghapus '.angka($count).' pesanan contoh');

        return back()->with('kabar', angka($count).' pesanan contoh dihapus.');
    }

    public function renewDemo(): RedirectResponse
    {
        abort_unless(config('hoho.prototype'), 404);
        Artisan::call('toko:contoh-baru');
        ActivityLog::record('pengaturan.contoh', 'Membuat ulang pesanan contoh');

        return back()->with('kabar', 'Pesanan contoh dibuat ulang mengikuti hari ini.');
    }
}
