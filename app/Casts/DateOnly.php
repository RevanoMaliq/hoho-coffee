<?php

namespace App\Casts;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Tanggal tanpa jam, disimpan sebagai "2026-12-29".
 * Cast "date" bawaan menambahkan 00:00:00, sehingga di SQLite tidak cocok saat dibandingkan dengan tanggal biasa.
 *
 * @implements CastsAttributes<CarbonImmutable, CarbonInterface|string>
 */
class DateOnly implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?CarbonImmutable
    {
        return $value === null ? null : CarbonImmutable::parse(substr((string) $value, 0, 10));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null || $value === '' ? null : CarbonImmutable::parse($value)->toDateString();
    }
}
