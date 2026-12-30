<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kelompok pilihan saat meracik, mis. Gula, Es, atau Tambahan. */
#[Fillable(['slug', 'name', 'hint', 'is_multiple', 'sort'])]
class OptionGroup extends Model
{
    protected function casts(): array
    {
        return ['is_multiple' => 'boolean'];
    }

    /** @return HasMany<Option, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(Option::class)->orderBy('sort')->orderBy('id');
    }

    /** @return BelongsToMany<Product, $this> */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }
}
