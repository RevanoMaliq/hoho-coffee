<?php

namespace App\Http\Controllers\Kelola;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Store;
use App\Models\User;
use App\Support\TemporaryPassword;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(): View
    {
        return view('kelola.pengguna.daftar', ['users' => User::query()->with('store')->orderByDesc('is_active')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return $this->form(new User(['role' => Role::Petugas, 'is_active' => true]));
    }

    /** Kata sandi sementara dibuat otomatis dan hanya tampil sekali. */
    public function store(Request $request): RedirectResponse
    {
        $password = TemporaryPassword::make();
        $user = User::create([...$this->validated($request), 'password' => $password, 'must_change_password' => true, 'is_active' => true]);
        ActivityLog::record('pengguna.tambah', "Menambah pengguna {$user->name} ({$user->role->label()})", $user);

        return redirect()->route('kelola.pengguna.index')->with('sandi', ['nama' => $user->name, 'email' => $user->email, 'sandi' => $password]);
    }

    public function edit(User $user): View
    {
        return $this->form($user);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = [...$this->validated($request, $user), 'is_active' => $request->boolean('aktif')];
        $staysOwner = $data['role'] === Role::Pemilik && $data['is_active'];
        if (! $staysOwner && ! User::query()->whereKeyNot($user->id)->where('role', Role::Pemilik)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['peran' => 'Harus ada paling sedikit satu pemilik yang aktif.']);
        }
        if ($user->is($request->user()) && ! $staysOwner) {
            throw ValidationException::withMessages(['peran' => 'Akun sendiri tidak bisa diturunkan atau dinonaktifkan. Minta pemilik lain melakukannya.']);
        }
        $user->update($data);
        ActivityLog::record('pengguna.ubah', "Mengubah pengguna {$user->name}", $user);

        return redirect()->route('kelola.pengguna.index')->with('kabar', "{$user->name} disimpan.");
    }

    /** Sandi untuk akun sendiri diganti di halaman profil, supaya tidak langsung keluar sebelum sandinya terbaca. */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect()->route('kelola.profil');
        }
        $password = TemporaryPassword::make();
        $user->update(['password' => $password, 'must_change_password' => true]);
        ActivityLog::record('pengguna.sandi', "Membuat kata sandi baru untuk {$user->name}", $user);

        return redirect()->route('kelola.pengguna.index')->with('sandi', ['nama' => $user->name, 'email' => $user->email, 'sandi' => $password]);
    }

    private function form(User $user): View
    {
        return view('kelola.pengguna.formulir', ['account' => $user, 'stores' => Store::query()->active()->get(), 'roles' => Role::cases()]);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?User $user = null): array
    {
        $request->merge(['email' => is_string($request->input('email')) ? mb_strtolower($request->input('email')) : null]);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user)],
            'peran' => ['required', Rule::enum(Role::class)],
            'gerai' => ['nullable', 'integer', 'exists:stores,id', Rule::requiredIf($request->input('peran') === Role::Petugas->value)],
        ], ['gerai.required' => 'Pilih gerai tempat barista ini bekerja.']);
        $role = Role::from($data['peran']);

        return ['name' => $data['nama'], 'email' => $data['email'], 'role' => $role, 'store_id' => $role === Role::Petugas ? (int) $data['gerai'] : null];
    }
}
