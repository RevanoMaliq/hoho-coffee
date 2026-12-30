<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Data dari sumber publik: gerai dan menu. Voucher adalah contoh.
        $this->call([StoreSeeder::class, MenuSeeder::class]);

        // Akun dan pesanan contoh hanya untuk mencoba di komputer sendiri.
        if (app()->environment('local')) {
            $this->call([DemoAccountSeeder::class, DemoOrderSeeder::class]);
        }
    }
}
