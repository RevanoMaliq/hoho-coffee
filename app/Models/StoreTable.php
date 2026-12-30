<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Meja dengan kode QR sendiri. Kode acaknya bisa diganti bila stikernya disalahgunakan. */
#[Fillable(['store_id', 'name', 'token', 'is_active', 'sort'])]
class StoreTable extends Model
{
    protected static function booted(): void
    {
        static::creating(fn (self $table) => $table->token ??= self::newToken());
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public static function newToken(): string
    {
        return Str::lower(Str::random(12));
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function url(): string
    {
        return url("/m/{$this->token}");
    }
}
