<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Pesan bareng: satu tautan, setiap orang memilih dari ponselnya sendiri, satu orang yang membayar. */
#[Fillable(['token', 'store_id', 'order_id', 'title', 'status'])]
class GroupOrder extends Model
{
    public const TERBUKA = 'terbuka';

    public const TERKUNCI = 'terkunci';

    public const DIPESAN = 'dipesan';

    protected static function booted(): void
    {
        static::creating(fn (self $group) => $group->token ??= Str::lower(Str::random(10)));
    }

    public function getRouteKeyName(): string
    {
        return 'token';
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return HasMany<GroupMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(GroupMember::class)->orderBy('id');
    }
}
