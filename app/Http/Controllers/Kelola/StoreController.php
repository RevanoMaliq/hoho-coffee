<?php

namespace App\Http\Controllers\Kelola;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Store;
use App\Models\StoreClosure;
use App\Support\Phone;
use App\Support\WriteTransaction;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StoreController extends Controller
{
    public function index(): View
    {
        return view('kelola.gerai.daftar', [
            'stores' => Store::query()->with('hours')->withCount(['tables' => fn ($q) => $q->where('is_active', true)])->orderBy('sort')->orderBy('name')->get(),
            'closures' => StoreClosure::query()->with('store')->where('date', '>=', now()->toDateString())->orderBy('date')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form((new Store(['is_active' => true, 'has_delivery' => true, 'has_tables' => true, 'bar_count' => 1]))->setRelation('hours', collect()));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Store(['sort' => (int) Store::query()->max('sort') + 1]));
    }

    public function edit(Store $store): View
    {
        return $this->form($store->load('hours'));
    }

    public function update(Request $request, Store $store): RedirectResponse
    {
        return $this->save($request, $store);
    }

    private function form(Store $store): View
    {
        return view('kelola.gerai.formulir', ['store' => $store]);
    }

    private function save(Request $request, Store $store): RedirectResponse
    {
        $request->merge(['huruf' => mb_strtoupper((string) $request->input('huruf'))]);
        $link = ['nullable', 'url:https', 'max:255'];
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:40'],
            'huruf' => ['required', 'string', 'regex:/^[A-Z]{1,2}$/', Rule::unique('stores', 'letter')->ignore($store)],
            'daerah' => ['nullable', 'string', 'max:60'], 'alamat' => ['required', 'string', 'max:200'], 'patokan' => ['nullable', 'string', 'max:120'],
            'whatsapp' => ['bail', 'nullable', 'string', 'max:30', fn ($attribute, $value, $fail) => Phone::isMobile($value) ? null : $fail('Nomor WhatsApp belum benar, contoh 0812 3456 7890.')],
            'lintang' => ['nullable', 'numeric', 'between:-90,90', 'required_with:bujur'], 'bujur' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lintang'],
            'peta' => $link, 'grabfood' => $link, 'gofood' => $link,
            'fasilitas' => ['array'], 'fasilitas.*' => [Rule::in(array_keys(Store::FEATURES))],
            'barista' => ['required', 'integer', 'between:1,10'],
            'catatan' => ['nullable', 'string', 'max:200'],
            'jam' => ['required', 'array', 'size:7'], 'jam.*.buka' => ['nullable', 'date_format:H:i'], 'jam.*.tutup' => ['nullable', 'date_format:H:i'], 'jam.*.libur' => ['nullable', 'boolean'],
        ], [
            'huruf.regex' => 'Awalan nomor berupa satu atau dua huruf.', 'huruf.unique' => 'Awalan ini sudah dipakai gerai lain.',
        ], ['huruf' => 'awalan nomor antrean', 'peta' => 'tautan peta', 'barista' => 'jumlah barista', 'jam.*.buka' => 'jam buka', 'jam.*.tutup' => 'jam tutup']);
        $this->checkHours($data['jam']);

        $isNew = ! $store->exists;
        WriteTransaction::run(function () use ($store, $data, $request, $isNew) {
            if ($isNew) {
                $store->slug = $this->uniqueSlug($data['nama']);
            }
            $store->fill([
                'name' => $data['nama'], 'letter' => $data['huruf'], 'area' => $data['daerah'] ?? null, 'address' => $data['alamat'], 'landmark' => $data['patokan'] ?? null,
                'phone' => Phone::normalize($data['whatsapp'] ?? null) ?: null, 'latitude' => $data['lintang'] ?? null, 'longitude' => $data['bujur'] ?? null,
                'maps_url' => $data['peta'] ?? null, 'grabfood_url' => $data['grabfood'] ?? null, 'gofood_url' => $data['gofood'] ?? null, 'features' => array_values($data['fasilitas'] ?? []),
                'bar_count' => (int) $data['barista'], 'data_note' => $data['catatan'] ?? null,
                'has_delivery' => $request->boolean('antar'), 'has_tables' => $request->boolean('meja'), 'is_active' => $request->boolean('aktif'),
            ])->save();
            foreach ($data['jam'] as $weekday => $hour) {
                $store->hours()->updateOrCreate(['weekday' => $weekday], ['opens_at' => $hour['buka'] ?? null, 'closes_at' => $hour['tutup'] ?? null, 'is_closed' => ! empty($hour['libur'])]);
            }
        });
        ActivityLog::record($isNew ? 'gerai.tambah' : 'gerai.ubah', $isNew ? "Menambah gerai {$store->name}" : "Mengubah data gerai {$store->name}", $store);

        return redirect()->route('kelola.gerai.index')->with('kabar', "Gerai {$store->name} disimpan.");
    }

    /** @param array<int, array{buka?: string|null, tutup?: string|null, libur?: mixed}> $hours */
    private function checkHours(array $hours): void
    {
        $errors = [];
        foreach (Store::WEEKDAYS as $weekday => $name) {
            $hour = $hours[$weekday] ?? [];
            // Tutup pukul 00.00 atau 02.00 berarti lewat tengah malam, jadi hanya jam yang sama persis yang ditolak.
            if (empty($hour['libur']) && (empty($hour['buka']) || empty($hour['tutup']) || $hour['buka'] === $hour['tutup'])) {
                $errors["jam.{$weekday}"] = "Isi jam buka dan jam tutup hari {$name}, atau centang libur.";
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** "tambah" sudah dipakai alamat formulir gerai baru. */
    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'gerai';
        $slug = $base;
        for ($i = 2; $slug === 'tambah' || Store::query()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    public function addClosure(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'gerai' => ['nullable', 'integer', 'exists:stores,id'], 'mulai' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:mulai'], 'alasan' => ['nullable', 'string', 'max:80'],
        ], [], ['mulai' => 'tanggal libur', 'sampai' => 'tanggal terakhir']);
        $from = CarbonImmutable::parse($data['mulai']);
        $to = CarbonImmutable::parse($data['sampai'] ?? $data['mulai']);
        if ($from->diffInDays($to) > 31) {
            throw ValidationException::withMessages(['sampai' => 'Libur paling panjang 31 hari dalam sekali isi.']);
        }
        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            StoreClosure::query()->updateOrCreate(['store_id' => $data['gerai'] ?? null, 'date' => $day->toDateString()], ['reason' => $data['alasan'] ?? null]);
        }
        $where = isset($data['gerai']) ? 'Gerai '.Store::query()->find($data['gerai'])->name : 'Semua gerai';
        ActivityLog::record('gerai.libur', "{$where} libur ".tanggal($from, 'D MMMM').($to->gt($from) ? ' sampai '.tanggal($to, 'D MMMM') : ''));

        return back()->with('kabar', 'Hari libur dicatat. Website tidak menerima pesanan di tanggal itu.');
    }

    public function removeClosure(StoreClosure $closure): RedirectResponse
    {
        $closure->delete();
        ActivityLog::record('gerai.libur', 'Membatalkan libur '.tanggal($closure->date, 'D MMMM').' di '.($closure->store?->name ?? 'semua gerai'));

        return back()->with('kabar', 'Hari libur dihapus.');
    }
}
