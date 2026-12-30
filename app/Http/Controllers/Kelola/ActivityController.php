<?php

namespace App\Http\Controllers\Kelola;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    /** Bagian depan dari kolom action, mis. "menu" untuk "menu.harga". */
    public const GROUPS = [
        'pesanan' => 'Pesanan', 'menu' => 'Menu dan harga', 'voucher' => 'Voucher', 'gerai' => 'Gerai', 'pelanggan' => 'Pelanggan', 'laporan' => 'Laporan',
        'pengguna' => 'Pengguna', 'pengaturan' => 'Aturan', 'akun' => 'Masuk dan kata sandi',
    ];

    public function __invoke(Request $request): View
    {
        $filters = $request->validate(['jenis' => ['nullable', 'in:'.implode(',', array_keys(self::GROUPS))], 'pengguna' => ['nullable', 'integer']]);
        $logs = ActivityLog::query()->with('user')
            ->when($filters['jenis'] ?? null, fn ($q, $group) => $q->where('action', 'like', "{$group}.%"))
            ->when($filters['pengguna'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->orderByDesc('id')->paginate(50)->withQueryString();

        return view('kelola.riwayat', ['logs' => $logs, 'groups' => self::GROUPS, 'users' => User::query()->orderBy('name')->get(['id', 'name']), 'filters' => $filters]);
    }
}
