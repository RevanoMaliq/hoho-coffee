<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Menu yang sedang habis di satu gerai. */
#[Fillable(['product_id', 'store_id', 'until'])]
class ProductStop extends Model
{
    protected function casts(): array
    {
        return ['until' => 'immutable_datetime'];
    }

    #[Scope]
    protected function current(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('until')->orWhere('until', '>', now()));
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
