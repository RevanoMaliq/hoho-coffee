<?php

namespace App\Http\Controllers\Kelola;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function show(): View
    {
        return view('kelola.masuk');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email'], 'password' => ['required', 'string']]);
        $data['email'] = Str::lower($data['email']);
        $key = "masuk|{$data['email']}|{$request->ip()}";
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.']);
        }
        if (! Auth::attempt([...$data, 'is_active' => true])) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('panel_terakhir', time());
        $request->user()->update(['last_login_at' => now()]);
        ActivityLog::record('akun.masuk', $request->user()->name.' masuk ke panel', $request->user());

        return redirect()->intended(route('kelola.ringkasan'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('kelola.masuk')->with('kabar', 'Kamu sudah keluar.');
    }
}
