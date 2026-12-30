<?php

namespace App\Services;

use App\Models\Option;
use App\Models\Product;

/** Satu baris pesanan yang sudah dicocokkan dengan menu. Harganya selalu dari database, bukan dari peramban. */
final readonly class Line
{
    /** @param list<Option> $options */
    public function __construct(
        public Product $product,
        public int $quantity,
        public array $options,
        public ?string $note = null,
        public ?string $person = null,
    ) {}

    public function unitPrice(): int
    {
        return $this->product->price + array_sum(array_map(fn (Option $option) => $option->price, $this->options));
    }

    public function subtotal(): int
    {
        return $this->unitPrice() * $this->quantity;
    }

    public function drinks(): int
    {
        return $this->product->isDrink() ? $this->quantity : 0;
    }

    /** @return array<string, mixed> */
    public function toOrderItem(): array
    {
        return [
            'product_id' => $this->product->id, 'kind' => $this->product->kind, 'name' => $this->product->name, 'art' => $this->product->art,
            'price' => $this->unitPrice(), 'quantity' => $this->quantity, 'note' => $this->note, 'person' => $this->person,
            'options' => array_map(fn (Option $option) => [
                'group' => $option->group->name, 'name' => $option->name, 'price' => $option->price, 'effect' => $option->effect, 'default' => $option->is_default,
            ], $this->options),
        ];
    }
}
