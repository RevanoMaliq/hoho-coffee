<?php

namespace Database\Seeders;

use App\Services\DemoOrders;
use Illuminate\Database\Seeder;

class DemoOrderSeeder extends Seeder
{
    public function run(): void
    {
        if (DemoOrders::orders()->exists()) {
            return;
        }
        app(DemoOrders::class)->rebuild();
    }
}
