<?php

namespace App\Http\Controllers\Kelola;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('kelola.profil', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:60'],
            'sandi_lama' => ['nullable', 'required_with:sandi_baru', 'current_password'],
            'sandi_baru' => [$user->must_change_password ? 'required' : 'nullable', 'confirmed', 'different:sandi_lama', Password::min(8)->letters()->numbers()],
        ], [
            'sandi_lama.current_password' => 'Kata sandi lama tidak cocok.',
            'sandi_lama.required_with' => 'Isi kata sandi lama dulu.',
        ], ['sandi_lama' => 'kata sandi lama', 'sandi_baru' => 'kata sandi baru']);

        $user->name = $data['nama'];
        if (! empty($data['sandi_baru'])) {
            $user->fill(['password' => $data['sandi_baru'], 'must_change_password' => false]);
            ActivityLog::record('akun.sandi', "{$user->name} mengganti kata sandi", $user);
        }
        $user->save();

        return empty($data['sandi_baru'])
            ? back()->with('kabar', 'Profil disimpan.')
            : redirect()->route('kelola.ringkasan')->with('kabar', 'Kata sandi sudah diganti.');
    }
}
