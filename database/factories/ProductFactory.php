<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Kopi '.fake()->unique()->numerify('Uji ####');

        return [
            'category_id' => fn () => Category::query()->value('id') ?? Category::create(['slug' => 'uji', 'name' => 'Uji'])->id,
            'slug' => Str::slug($name), 'name' => $name, 'description' => 'Menu untuk uji', 'price' => 20000, 'price_source' => 'gerai', 'kind' => 'minuman', 'is_active' => true,
        ];
    }
}
