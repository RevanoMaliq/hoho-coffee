<?php

namespace App\Http\Controllers\Kelola;

use App\Enums\OrderMethod;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Voucher;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VoucherController extends Controller
{
    public function index(): View
    {
        $used = fn ($q) => $q->where('status', '!=', OrderStatus::Batal);

        return view('kelola.voucher.daftar', [
            'vouchers' => Voucher::query()->withCount(['orders as used' => $used])->withSum(['orders as given' => $used], 'voucher_discount')->withSum(['orders as sales' => $used], 'subtotal')
                ->orderByDesc('is_active')->orderBy('sort')->orderBy('id')->get(),
        ]);
    }

    /** Isian awal bisa datang dari saran di halaman ringkasan. */
    public function create(Request $request): View
    {
        $time = fn (string $key) => preg_match('/^\d{2}:\d{2}$/', (string) $request->query($key)) ? $request->query($key) : null;

        return view('kelola.voucher.formulir', ['voucher' => new Voucher([
            'name' => mb_substr((string) $request->query('nama'), 0, 60) ?: null, 'from_time' => $time('dari'), 'to_time' => $time('pukul_sampai'),
            'kind' => 'persen', 'amount' => 15, 'max_discount' => 10000, 'min_subtotal' => 25000, 'is_active' => true, 'is_public' => true, 'per_member' => 1,
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $voucher = Voucher::create([...$this->validated($request), 'sort' => (int) Voucher::query()->max('sort') + 1]);
        ActivityLog::record('voucher.tambah', "Menambah voucher {$voucher->code}", $voucher);

        return redirect()->route('kelola.voucher.index')->with('kabar', "Voucher {$voucher->code} sudah tampil di website.");
    }

    public function edit(Voucher $voucher): View
    {
        return view('kelola.voucher.formulir', ['voucher' => $voucher]);
    }

    public function update(Request $request, Voucher $voucher): RedirectResponse
    {
        $voucher->update($this->validated($request, $voucher));
        ActivityLog::record('voucher.ubah', "Mengubah voucher {$voucher->code}", $voucher);

        return redirect()->route('kelola.voucher.index')->with('kabar', "Voucher {$voucher->code} disimpan.");
    }

    /** Voucher yang pernah dipakai cukup dimatikan, supaya laporannya tetap utuh. */
    public function destroy(Voucher $voucher): RedirectResponse
    {
        if ($voucher->usedCount() > 0) {
            $voucher->update(['is_active' => false]);
        } else {
            $voucher->delete();
        }
        ActivityLog::record('voucher.hapus', "Menghentikan voucher {$voucher->code}", $voucher->exists ? $voucher : null);

        return redirect()->route('kelola.voucher.index')->with('kabar', "Voucher {$voucher->code} dihentikan.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Voucher $voucher = null): array
    {
        $digits = fn (string $key) => is_string($request->input($key)) && $request->input($key) !== '' ? preg_replace('/\D/', '', $request->input($key)) : null;
        $request->merge(['kode' => mb_strtoupper(preg_replace('/\s+/', '', (string) $request->input('kode'))), 'nilai' => $digits('nilai'), 'paling_besar' => $digits('paling_besar'), 'belanja' => $digits('belanja')]);
        $data = $request->validate([
            'kode' => ['required', 'string', 'regex:/^[A-Z0-9]{3,20}$/', Rule::unique('vouchers', 'code')->ignore($voucher)],
            'nama' => ['required', 'string', 'max:60'],
            'keterangan' => ['nullable', 'string', 'max:160'],
            'macam' => ['required', Rule::in(array_keys(Voucher::KINDS))],
            'nilai' => ['required', 'integer', 'min:1', $request->input('macam') === 'persen' ? 'max:100' : 'max:1000000'],
            'paling_besar' => ['nullable', 'integer', 'max:1000000'],
            'belanja' => ['nullable', 'integer', 'max:10000000'],
            'minuman' => ['nullable', 'integer', 'between:0,50'],
            'cara' => ['array'], 'cara.*' => [Rule::enum(OrderMethod::class)],
            'mulai' => ['nullable', 'date_format:Y-m-d'], 'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:mulai'],
            'dari' => ['nullable', 'date_format:H:i', 'required_with:pukul_sampai'], 'pukul_sampai' => ['nullable', 'date_format:H:i', 'required_with:dari', 'after:dari'],
            'kuota' => ['nullable', 'integer', 'min:1', 'max:100000'], 'per_orang' => ['nullable', 'integer', 'min:1', 'max:100'],
        ], [
            'kode.regex' => 'Kode voucher 3 sampai 20 huruf atau angka, tanpa spasi.', 'pukul_sampai.after' => 'Jam selesai harus setelah jam mulai.', 'nilai.max' => 'Potongannya terlalu besar.',
        ], [
            'kode' => 'kode voucher', 'nilai' => 'besar potongan', 'paling_besar' => 'potongan paling besar', 'belanja' => 'belanja paling sedikit', 'minuman' => 'jumlah minuman',
            'mulai' => 'tanggal mulai', 'sampai' => 'tanggal terakhir', 'dari' => 'jam mulai', 'pukul_sampai' => 'jam selesai', 'per_orang' => 'jatah per orang',
        ]);

        return [
            'code' => $data['kode'], 'name' => $data['nama'], 'description' => $data['keterangan'] ?? null, 'kind' => $data['macam'], 'amount' => (int) $data['nilai'],
            'max_discount' => $data['macam'] === 'persen' && ! empty($data['paling_besar']) ? (int) $data['paling_besar'] : null,
            'min_subtotal' => (int) ($data['belanja'] ?? 0), 'min_drinks' => (int) ($data['minuman'] ?? 0),
            'methods' => empty($data['cara']) || count($data['cara']) === count(OrderMethod::cases()) ? null : array_values($data['cara']),
            'starts_on' => $data['mulai'] ?? null, 'ends_on' => $data['sampai'] ?? null, 'from_time' => $data['dari'] ?? null, 'to_time' => $data['pukul_sampai'] ?? null,
            'quota' => $data['kuota'] ?? null, 'per_member' => $data['per_orang'] ?? null,
            'is_first_order' => $request->boolean('pertama'), 'is_group' => $request->boolean('bareng'), 'is_public' => $request->boolean('tampil'), 'is_active' => $request->boolean('aktif'),
        ];
    }
}
