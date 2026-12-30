<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Rentang tanggal untuk laporan. Kedua ujungnya ikut dihitung. */
final readonly class Period
{
    /** Batas setahun, supaya satu halaman tidak menghitung data bertahun-tahun. */
    private const LONGEST = 366;

    public function __construct(public CarbonImmutable $from, public CarbonImmutable $to) {}

    public static function last(int $days): self
    {
        $today = CarbonImmutable::today();

        return new self($today->subDays($days - 1), $today);
    }

    public static function fromRequest(Request $request, int $days = 30): self
    {
        $data = $request->validate(
            ['dari' => ['nullable', 'date_format:Y-m-d'], 'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari']],
            attributes: ['dari' => 'tanggal awal', 'sampai' => 'tanggal akhir'],
        );
        $to = CarbonImmutable::parse($data['sampai'] ?? 'today')->startOfDay();
        $from = isset($data['dari']) ? CarbonImmutable::parse($data['dari'])->startOfDay() : $to->subDays($days - 1);

        return new self($from->max($to->subDays(self::LONGEST - 1)), $to);
    }

    /** @return array<string, self> */
    public static function presets(): array
    {
        $today = CarbonImmutable::today();
        $lastMonth = $today->subMonthNoOverflow();

        return [
            'Hari ini' => self::last(1), '7 hari' => self::last(7), '30 hari' => self::last(30),
            'Bulan ini' => new self($today->startOfMonth(), $today),
            'Bulan lalu' => new self($lastMonth->startOfMonth(), $lastMonth->endOfMonth()->startOfDay()),
        ];
    }

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to) + 1;
    }

    /** Rentang sama panjang tepat sebelumnya, untuk perbandingan. */
    public function previous(): self
    {
        return new self($this->from->subDays($this->days()), $this->from->subDay());
    }

    public function equals(self $other): bool
    {
        return $this->from->isSameDay($other->from) && $this->to->isSameDay($other->to);
    }

    public function text(): string
    {
        return $this->from->isSameDay($this->to)
            ? tanggal($this->from, 'D MMMM YYYY')
            : tanggal($this->from, $this->from->isSameYear($this->to) ? 'D MMMM' : 'D MMMM YYYY').' sampai '.tanggal($this->to, 'D MMMM YYYY');
    }

    /** @return array{dari: string, sampai: string} */
    public function query(): array
    {
        return ['dari' => $this->from->toDateString(), 'sampai' => $this->to->toDateString()];
    }
}
