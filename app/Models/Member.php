<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Pemilik kartu setia. Dikenali dari kunci acak di ponselnya, tanpa kata sandi. */
#[Fillable(['key_hash', 'name', 'phone', 'windows', 'rewards', 'drinks', 'is_demo'])]
class Member extends Model
{
    protected $attributes = ['windows' => 0, 'rewards' => 0, 'drinks' => 0];

    protected function casts(): array
    {
        return ['windows' => 'integer', 'rewards' => 'integer', 'drinks' => 'integer', 'is_demo' => 'boolean'];
    }

    public static function hashKey(string $key): string
    {
        return hash('sha256', $key);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<Stamp, $this> */
    public function stamps(): HasMany
    {
        return $this->hasMany(Stamp::class);
    }

    public function hasOrdered(): bool
    {
        return $this->exists && $this->orders()->where('status', '!=', OrderStatus::Batal)->exists();
    }
}
