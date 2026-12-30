<?php

namespace App\Models;

use App\Casts\DateOnly;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Once;

#[Fillable(['store_id', 'date', 'reason'])]
class StoreClosure extends Model
{
    protected static function booted(): void
    {
        // Jadwal yang sudah dibaca harus dilupakan begitu daftar libur berubah.
        static::saved(fn () => Once::flush());
        static::deleted(fn () => Once::flush());
    }

    protected function casts(): array
    {
        return ['date' => DateOnly::class];
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Daftar libur dibaca sekali per permintaan halaman. Kemarin ikut dibaca,
     * karena jam kerja kemarin bisa berakhir lewat tengah malam.
     */
    public static function covers(Store $store, CarbonInterface $date): bool
    {
        $upcoming = once(fn () => self::query()->where('date', '>=', now()->subDay()->toDateString())->get(['store_id', 'date'])
            ->map(fn (self $c) => ($c->store_id ?? 'semua').'|'.$c->date->toDateString())->flip()->all());
        $day = $date->toDateString();

        return isset($upcoming["{$store->id}|{$day}"]) || isset($upcoming["semua|{$day}"]);
    }
}
