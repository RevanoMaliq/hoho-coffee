<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Akun contoh untuk mencoba panel. Kata sandinya ada di .env (TOKO_SANDI_CONTOH). */
class DemoAccountSeeder extends Seeder
{
    public const DOMAIN = '@contoh.test';

    public function run(): void
    {
        $accounts = [
            ['Pemilik contoh', 'pemilik', Role::Pemilik, null],
            ['Admin contoh', 'admin', Role::Admin, null],
            ['Barista Tunjungan', 'tunjungan', Role::Petugas, 'tunjungan'],
            ['Barista G-Walk', 'g-walk', Role::Petugas, 'g-walk'],
            ['Barista PTC', 'ptc', Role::Petugas, 'ptc'],
        ];
        foreach ($accounts as [$name, $user, $role, $store]) {
            User::updateOrCreate(['email' => $user.self::DOMAIN], [
                'name' => $name, 'role' => $role, 'password' => config('hoho.demo_password'), 'is_active' => true,
                'store_id' => $store ? Store::where('slug', $store)->value('id') : null,
            ]);
        }
    }
}
