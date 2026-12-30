<?php

namespace App\Models;

use App\Casts\DateOnly;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['store_id', 'message', 'starts_on', 'ends_on', 'is_active'])]
class Announcement extends Model
{
    protected function casts(): array
    {
        return ['starts_on' => DateOnly::class, 'ends_on' => DateOnly::class, 'is_active' => 'boolean'];
    }

    #[Scope]
    protected function showing(Builder $query): void
    {
        $today = now()->toDateString();
        $query->where('is_active', true)->where('starts_on', '<=', $today)->where('ends_on', '>=', $today);
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
