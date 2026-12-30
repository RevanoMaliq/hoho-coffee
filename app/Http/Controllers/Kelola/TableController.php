<?php

namespace App\Http\Controllers\Kelola;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Store;
use App\Models\StoreTable;
use App\Support\Panel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Meja dan kode QR-nya. */
class TableController extends Controller
{
    public function index(Panel $panel): View
    {
        $store = $panel->singleStore() ?? abort(404);

        return view('kelola.gerai.meja', ['store' => $store, 'tables' => $store->tables()->get()]);
    }

    public function store(Request $request, Store $store): RedirectResponse
    {
        $data = $request->validate(['dari' => ['required', 'integer', 'between:1,200'], 'sampai' => ['required', 'integer', 'gte:dari', 'max:200']], ['sampai.gte' => 'Nomor terakhir tidak boleh lebih kecil dari nomor pertama.'], ['dari' => 'nomor pertama', 'sampai' => 'nomor terakhir']);
        $added = 0;
        foreach (range((int) $data['dari'], (int) $data['sampai']) as $number) {
            $added += (int) $store->tables()->firstOrCreate(['name' => (string) $number], ['sort' => $number])->wasRecentlyCreated;
        }
        ActivityLog::record('gerai.meja', "Menambah {$added} meja di {$store->name}", $store);

        return back()->with('kabar', $added ? "{$added} meja ditambahkan." : 'Semua nomor itu sudah ada.');
    }

    public function update(Request $request, StoreTable $table): RedirectResponse
    {
        if ($request->boolean('kode_baru')) {
            $table->update(['token' => StoreTable::newToken()]);
            ActivityLog::record('gerai.meja', "Mengganti kode QR meja {$table->name} di {$table->store->name}", $table);

            return back()->with('kabar', "Kode QR meja {$table->name} diganti. Stiker yang lama tidak berlaku lagi, jadi cetak ulang.");
        }
        $data = $request->validate(['nama' => ['required', 'string', 'max:20', Rule::unique('store_tables', 'name')->where('store_id', $table->store_id)->ignore($table)]], attributes: ['nama' => 'nama meja']);
        $table->update(['name' => $data['nama'], 'is_active' => $request->boolean('aktif')]);
        ActivityLog::record('gerai.meja', "Mengubah meja {$table->name} di {$table->store->name}", $table);

        return back()->with('kabar', "Meja {$table->name} disimpan.");
    }

    public function destroy(StoreTable $table): RedirectResponse
    {
        $table->delete();
        ActivityLog::record('gerai.meja', "Menghapus meja {$table->name} di {$table->store->name}");

        return back()->with('kabar', "Meja {$table->name} dihapus.");
    }

    public function print(Store $store): View
    {
        return view('kelola.gerai.cetak-meja', ['store' => $store, 'tables' => $store->tables()->where('is_active', true)->get()]);
    }
}
