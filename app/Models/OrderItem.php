<?php

namespace App\Models;

use App\Support\OptionText;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'product_id', 'kind', 'name', 'art', 'price', 'quantity', 'options', 'note', 'person', 'done_at'])]
class OrderItem extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['price' => 'integer', 'quantity' => 'integer', 'options' => 'array', 'done_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function subtotal(): int
    {
        return $this->price * $this->quantity;
    }

    /** Pilihan yang berbeda dari biasanya, mis. "Gula sedikit, tambah espresso". */
    public function optionText(): string
    {
        return OptionText::from($this->options);
    }
}
