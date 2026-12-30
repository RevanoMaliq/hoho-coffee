<?php

namespace Database\Seeders;

use App\Models\Store;
use Illuminate\Database\Seeder;

class StoreSeeder extends Seeder
{
    public function run(): void
    {
        foreach (require database_path('data/gerai.php') as $sort => $data) {
            ['hours' => [$opens, $closes], 'tables' => $tables] = $data;
            unset($data['hours'], $data['tables']);
            $store = Store::updateOrCreate(['slug' => $data['slug']], [...$data, 'sort' => $sort]);
            foreach (range(1, 7) as $weekday) {
                $store->hours()->updateOrCreate(['weekday' => $weekday], ['opens_at' => $opens, 'closes_at' => $closes, 'is_closed' => false]);
            }
            foreach ($tables ? range(1, $tables) : [] as $number) {
                $store->tables()->firstOrCreate(['name' => (string) $number], ['sort' => $number]);
            }
        }
    }
}
