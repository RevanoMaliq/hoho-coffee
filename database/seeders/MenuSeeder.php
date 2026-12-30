<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Models\Voucher;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $menu = require database_path('data/menu.php');

        $groups = [];
        foreach (array_keys($menu['groups']) as $sort => $slug) {
            [$name, $hint, $multiple, $options] = $menu['groups'][$slug];
            $group = OptionGroup::updateOrCreate(['slug' => $slug], ['name' => $name, 'hint' => $hint, 'is_multiple' => $multiple, 'sort' => $sort]);
            foreach ($options as $order => [$label, $price, $effect, $default]) {
                $group->options()->updateOrCreate(['name' => $label], ['price' => $price, 'effect' => $effect, 'is_default' => $default, 'sort' => $order]);
            }
            $groups[$slug] = $group->id;
        }

        $sort = 0;
        foreach (array_keys($menu['categories']) as $order => $slug) {
            $category = Category::updateOrCreate(['slug' => $slug], ['name' => $menu['categories'][$slug], 'sort' => $order]);
            foreach ($menu['products'][$slug] as $key => $row) {
                [$name, $description, $price, $source, $taste, $tags, $contains, $choices] = $row;
                $product = Product::updateOrCreate(['slug' => $key], [
                    'category_id' => $category->id, 'name' => $name, 'description' => $description, 'price' => $price, 'price_source' => $source,
                    'kind' => $slug === 'camilan' ? 'makanan' : 'minuman', 'art' => $menu['art'][$key] ?? $key, 'tags' => $tags, 'contains' => $contains,
                    'taste' => $taste ? array_combine(array_keys(Product::TASTES), $taste) : null,
                    'is_favorite' => $row[8] ?? false, 'note' => $row[9] ?? null, 'sort' => $sort++,
                ]);
                $product->optionGroups()->sync(array_map(fn (string $choice) => $groups[$choice], $choices));
            }
        }

        foreach (require database_path('data/voucher.php') as $order => $voucher) {
            Voucher::updateOrCreate(['code' => $voucher['code']], [...$voucher, 'sort' => $order]);
        }
    }
}
