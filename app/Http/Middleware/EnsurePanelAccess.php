<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Panel hanya untuk akun aktif, dan sesi yang lama ditinggal ditutup sendiri. */
class EnsurePanelAccess
{
    private const LAST_SEEN = 'panel_terakhir';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $lastSeen = (int) $request->session()->get(self::LAST_SEEN, time());
        $idle = time() - $lastSeen > config('hoho.panel_idle_minutes') * 60;

        if (! $user->is_active || $idle) {
            Auth::logout();
            $request->session()->forget(self::LAST_SEEN);
            $request->session()->regenerate();
            abort_if($request->expectsJson(), 401);

            return redirect()->route('kelola.masuk')->withErrors(['email' => $idle ? 'Sesi berakhir karena lama tidak dipakai. Silakan masuk lagi.' : 'Akun ini sudah dinonaktifkan. Hubungi pemilik.']);
        }

        // Pengecekan pesanan baru berjalan sendiri, jadi tidak dihitung sebagai pemakaian.
        if (! $request->routeIs('kelola.denyut', 'kelola.papan.isi')) {
            $request->session()->put(self::LAST_SEEN, time());
        }

        if ($user->must_change_password && ! $request->routeIs('kelola.profil', 'kelola.profil.simpan', 'kelola.keluar')) {
            return redirect()->route('kelola.profil')->with('kabar', 'Ganti kata sandi dulu sebelum memakai panel.');
        }

        return $next($request);
    }
}
