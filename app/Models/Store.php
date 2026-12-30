<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\StoreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['slug', 'letter', 'name', 'area', 'address', 'landmark', 'phone', 'latitude', 'longitude', 'maps_url', 'grabfood_url', 'gofood_url', 'features', 'rating', 'rating_count', 'rating_source', 'bar_count', 'has_delivery', 'has_tables', 'paused_until', 'data_note', 'is_active', 'sort'])]
class Store extends Model
{
    /** @use HasFactory<StoreFactory> */
    use HasFactory;

    public const WEEKDAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    /** Fasilitas yang punya ikon di halaman gerai. */
    public const FEATURES = ['wifi' => 'Wi-Fi', 'colokan' => 'Banyak colokan', 'komik' => 'Komik dan novel', 'permainan' => 'Permainan papan', 'outdoor' => 'Area luar', 'lantai-dua' => 'Dua lantai', 'mal' => 'Di dalam mal'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float', 'longitude' => 'float', 'rating' => 'float', 'rating_count' => 'integer', 'features' => 'array', 'bar_count' => 'integer',
            'has_delivery' => 'boolean', 'has_tables' => 'boolean', 'is_active' => 'boolean', 'paused_until' => 'immutable_datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort')->orderBy('name');
    }

    /** @return HasMany<StoreHour, $this> */
    public function hours(): HasMany
    {
        return $this->hasMany(StoreHour::class)->orderBy('weekday');
    }

    /** @return HasMany<StoreClosure, $this> */
    public function closures(): HasMany
    {
        return $this->hasMany(StoreClosure::class);
    }

    /** @return HasMany<StoreTable, $this> */
    public function tables(): HasMany
    {
        return $this->hasMany(StoreTable::class)->orderBy('sort')->orderBy('id');
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<ProductStop, $this> */
    public function stops(): HasMany
    {
        return $this->hasMany(ProductStop::class);
    }

    /**
     * Jam buka dan tutup untuk hari kerja tertentu, atau null bila libur.
     * Jam tutup yang tidak lebih besar dari jam buka berarti melewati tengah malam: 10.00 sampai 00.00.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    public function hoursOn(CarbonInterface $date): ?array
    {
        $hour = $this->hours->firstWhere('weekday', $date->dayOfWeekIso);
        if (! $hour || $hour->is_closed || ! $hour->opens_at || ! $hour->closes_at || StoreClosure::covers($this, $date)) {
            return null;
        }
        $day = CarbonImmutable::parse($date->toDateString());
        $opens = $day->setTimeFromTimeString($hour->opens_at);
        $closes = $day->setTimeFromTimeString($hour->closes_at);

        return [$opens, $closes->lte($opens) ? $closes->addDay() : $closes];
    }

    /**
     * Jam kerja yang sedang berjalan pada waktu itu. Lewat tengah malam, yang berlaku masih jam kerja kemarin.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    public function shiftAt(CarbonInterface $at): ?array
    {
        foreach ([$at->toImmutable()->subDay(), $at->toImmutable()] as $day) {
            $hours = $this->hoursOn($day);
            if ($hours && $at->gte($hours[0]) && $at->lt($hours[1])) {
                return $hours;
            }
        }

        return null;
    }

    public function isOpenAt(CarbonInterface $at): bool
    {
        return $this->shiftAt($at) !== null;
    }

    /** Hari kerja gerai: pesanan pukul 00.30 masih milik hari sebelumnya bila gerai tutup pukul 02.00. */
    public function businessDay(CarbonInterface $at): CarbonImmutable
    {
        return ($this->shiftAt($at)[0] ?? $at->toImmutable())->startOfDay();
    }

    public function isPaused(): bool
    {
        return $this->paused_until !== null && $this->paused_until->isFuture();
    }

    /** Pesanan yang masuk sekarang bisa langsung diracik. */
    public function takesOrdersNow(): bool
    {
        return $this->is_active && ! $this->isPaused() && $this->isOpenAt(now());
    }

    /**
     * Status saat ini untuk panel dan halaman yang dibaca mesin pencari.
     *
     * @return array{open: bool, text: string}
     */
    public function statusNow(): array
    {
        $now = CarbonImmutable::now();
        if ($shift = $this->shiftAt($now)) {
            return ['open' => true, 'text' => 'Buka sampai '.jam($shift[1])];
        }
        for ($i = 0; $i <= 14; $i++) {
            $hours = $this->hoursOn($now->addDays($i));
            if ($hours && $hours[0]->gt($now)) {
                $day = match (true) {
                    $i === 0 => 'pukul',
                    $i === 1 => 'besok pukul',
                    default => tanggal($hours[0], $i < 7 ? 'dddd' : 'D MMMM').' pukul',
                };

                return ['open' => false, 'text' => "Tutup, buka {$day} ".jam($hours[0])];
            }
        }

        return ['open' => false, 'text' => 'Sedang tutup'];
    }

    /**
     * Jam buka seminggu yang dirapatkan, mis. "Setiap hari 10.00 sampai 00.00".
     *
     * @return list<array{days: string, text: string}>
     */
    public function weeklyHours(): array
    {
        $groups = [];
        foreach ($this->hours as $hour) {
            $text = $hour->is_closed || ! $hour->opens_at ? 'Tutup' : jam($hour->opens_at).' sampai '.jam($hour->closes_at);
            $last = array_key_last($groups);
            if ($last !== null && $groups[$last]['text'] === $text) {
                $groups[$last]['to'] = $hour->weekday;
            } else {
                $groups[] = ['from' => $hour->weekday, 'to' => $hour->weekday, 'text' => $text];
            }
        }

        return array_map(fn (array $g) => [
            'days' => match (true) {
                $g['from'] === 1 && $g['to'] === 7 => 'Setiap hari',
                $g['from'] === $g['to'] => self::WEEKDAYS[$g['from']],
                default => self::WEEKDAYS[$g['from']].' sampai '.self::WEEKDAYS[$g['to']],
            },
            'text' => $g['text'],
        ], $groups);
    }

    /** Jarak garis lurus dalam kilometer, atau null bila titik gerai belum ada. */
    public function distanceTo(float $latitude, float $longitude): ?float
    {
        if ($this->latitude === null || $this->longitude === null) {
            return null;
        }
        $rad = M_PI / 180;
        $a = sin(($latitude - $this->latitude) * $rad / 2) ** 2
            + cos($this->latitude * $rad) * cos($latitude * $rad) * sin(($longitude - $this->longitude) * $rad / 2) ** 2;

        return 12742 * asin(sqrt($a));
    }
}
