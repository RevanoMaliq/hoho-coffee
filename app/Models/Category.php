<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['slug', 'name', 'sort'])]
class Category extends Model
{
    protected static function booted(): void
    {
        // Nama jenis ikut dicari, jadi teks pencarian produknya perlu disegarkan.
        static::updated(fn (self $category) => $category->wasChanged('name') ? $category->products()->get()->each->save() : null);
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
