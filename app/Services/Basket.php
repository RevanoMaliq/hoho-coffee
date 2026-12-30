<?php

namespace App\Services;

use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Models\ProductStop;
use App\Models\Store;
use Illuminate\Support\Collection;

/**
 * Mengubah kiriman dari ponsel menjadi baris pesanan yang benar menurut menu.
 * Pilihan yang tidak dikenal dibuang, dan pilihan wajib yang kosong diisi dengan bawaannya.
 */
class Basket
{
    /**
     * @param  list<array{product: int, quantity: int, options?: list<int>, note?: string|null, person?: string|null}>  $items
     * @return array{lines: Collection<int, Line>, problems: list<array{line: int, product: string|null, message: string}>}
     */
    public function resolve(array $items, Store $store): array
    {
        $products = Product::query()->active()->with('optionGroups.options.group')->whereKey(array_column($items, 'product'))->get()->keyBy('id');
        $stopped = ProductStop::query()->current()->where('store_id', $store->id)->pluck('product_id')->flip();
        $lines = collect();
        $problems = [];
        foreach (array_values($items) as $index => $item) {
            $product = $products->get($item['product']);
            if (! $product) {
                $problems[] = ['line' => $index, 'product' => null, 'message' => 'Menu ini sudah tidak ada.'];

                continue;
            }
            if ($stopped->has($product->id)) {
                $problems[] = ['line' => $index, 'product' => $product->name, 'message' => "{$product->name} sedang habis di gerai ini."];

                continue;
            }
            $quantity = max(1, min((int) config('hoho.max_quantity'), (int) $item['quantity']));
            $lines->push(new Line($product, $quantity, $this->options($product, $item['options'] ?? []), $this->text($item['note'] ?? null, 120), $this->text($item['person'] ?? null, 40)));
        }

        return ['lines' => $lines, 'problems' => $problems];
    }

    /**
     * @param  list<int>  $chosen
     * @return list<Option>
     */
    private function options(Product $product, array $chosen): array
    {
        $result = [];
        foreach ($product->optionGroups as $group) {
            /** @var OptionGroup $group */
            $available = $group->options->where('is_active', true);
            if ($group->is_multiple) {
                // Tambahan boleh diulang, mis. dua kali espresso, paling banyak tiga.
                foreach ($available as $option) {
                    $times = min(3, count(array_keys($chosen, $option->id, true)));
                    for ($i = 0; $i < $times; $i++) {
                        $result[] = $option;
                    }
                }

                continue;
            }
            $option = $available->first(fn (Option $o) => in_array($o->id, $chosen, true)) ?? $available->firstWhere('is_default', true) ?? $available->first();
            if ($option) {
                $result[] = $option;
            }
        }

        return self::withoutIceWhenHot($result);
    }

    /**
     * Minuman panas tidak punya takaran es, jadi pilihannya tidak ikut dicetak.
     *
     * @param  list<Option>  $options
     * @return list<Option>
     */
    public static function withoutIceWhenHot(array $options): array
    {
        $hot = collect($options)->contains(fn (Option $o) => $o->effect === 'panas');

        return $hot ? array_values(array_filter($options, fn (Option $o) => $o->group->slug !== 'es')) : $options;
    }

    private function text(?string $text, int $length): ?string
    {
        $text = trim(preg_replace('/\s+/', ' ', (string) $text));

        return $text === '' ? null : mb_substr($text, 0, $length);
    }
}
