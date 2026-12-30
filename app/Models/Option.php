<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['option_group_id', 'name', 'price', 'effect', 'is_default', 'is_active', 'sort'])]
class Option extends Model
{
    /** Pengaruh pilihan pada gambar gelas dan ukuran rasa. Sama dengan daftar di resources/app/art/recipe.ts. */
    public const EFFECTS = [
        'panas' => 'Disajikan panas', 'es-sedikit' => 'Es sedikit', 'es-tanpa' => 'Tanpa es', 'gula-kurang' => 'Gula sedikit', 'gula-tanpa' => 'Tanpa gula',
        'espresso' => 'Tambah espresso', 'es-krim' => 'Tambah es krim', 'cookies' => 'Tambah cookies', 'sirup' => 'Tambah sirup', 'besar' => 'Ukuran besar',
    ];

    protected function casts(): array
    {
        return ['price' => 'integer', 'is_default' => 'boolean', 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<OptionGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(OptionGroup::class, 'option_group_id');
    }
}
