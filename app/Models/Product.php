<?php

namespace App\Models;

use App\Support\SearchText;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['category_id', 'slug', 'name', 'description', 'price', 'price_source', 'kind', 'art', 'photo_path', 'tags', 'taste', 'contains', 'note', 'is_favorite', 'is_active', 'sort'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    /** Dari mana harganya berasal. Selain "gerai", pembeli melihat bahwa harganya belum dipastikan. */
    public const PRICE_SOURCES = ['gerai' => 'Dipastikan gerai', 'gofood-2023' => 'Menu GoFood April 2023', 'ulasan' => 'Ulasan pengunjung', 'perkiraan' => 'Perkiraan'];

    /** Versi pendek untuk daftar menu di ponsel. */
    public const PRICE_SOURCES_SHORT = ['gerai' => 'Harga dipastikan', 'gofood-2023' => 'Harga GoFood 2023', 'ulasan' => 'Harga dari ulasan', 'perkiraan' => 'Harga perkiraan'];

    public const TASTES = ['kopi' => 'Kopi', 'manis' => 'Manis', 'susu' => 'Susu', 'segar' => 'Segar'];

    public const TAGS = ['kopi' => 'Kopi', 'tanpa-kopi' => 'Tanpa kopi', 'teh' => 'Teh', 'matcha' => 'Matcha', 'cokelat' => 'Cokelat', 'buah' => 'Buah', 'soda' => 'Bersoda', 'es-krim' => 'Pakai es krim', 'gurih' => 'Gurih', 'manis' => 'Manis'];

    protected function casts(): array
    {
        return ['price' => 'integer', 'tags' => 'array', 'taste' => 'array', 'contains' => 'array', 'is_favorite' => 'boolean', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $product) {
            $tags = collect($product->tags)->map(fn ($tag) => self::TAGS[$tag] ?? $tag)->implode(' ');
            $product->search_text = mb_substr(SearchText::normalize(implode(' ', [$product->name, $product->description, $tags, $product->category()->value('name')])), 0, 500);
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort')->orderBy('id');
    }

    /** Semua kata harus ada, urutannya bebas. */
    #[Scope]
    protected function matching(Builder $query, ?string $text): void
    {
        foreach (SearchText::words($text) as $word) {
            $query->where('search_text', 'like', "%{$word}%");
        }
    }

    public function isDrink(): bool
    {
        return $this->kind === 'minuman';
    }

    public function hasConfirmedPrice(): bool
    {
        return $this->price_source === 'gerai';
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsToMany<OptionGroup, $this> */
    public function optionGroups(): BelongsToMany
    {
        return $this->belongsToMany(OptionGroup::class)->orderBy('sort')->orderBy('option_groups.id');
    }

    /** @return HasMany<ProductStop, $this> */
    public function stops(): HasMany
    {
        return $this->hasMany(ProductStop::class);
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? '/unggahan/'.$this->photo_path : null;
    }
}
