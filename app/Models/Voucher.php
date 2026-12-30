<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\OrderMethod;
use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'description', 'kind', 'amount', 'max_discount', 'min_subtotal', 'min_drinks', 'methods', 'starts_on', 'ends_on', 'from_time', 'to_time', 'quota', 'per_member', 'is_first_order', 'is_group', 'is_public', 'is_active', 'sort'])]
class Voucher extends Model
{
    public const KINDS = ['persen' => 'Potongan persen', 'nominal' => 'Potongan rupiah', 'ongkir' => 'Potongan ongkir'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer', 'max_discount' => 'integer', 'min_subtotal' => 'integer', 'min_drinks' => 'integer', 'methods' => 'array',
            'starts_on' => DateOnly::class, 'ends_on' => DateOnly::class, 'quota' => 'integer', 'per_member' => 'integer',
            'is_first_order' => 'boolean', 'is_group' => 'boolean', 'is_public' => 'boolean', 'is_active' => 'boolean',
        ];
    }

    #[Scope]
    protected function running(Builder $query): void
    {
        $today = now()->toDateString();
        $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_on')->orWhere('starts_on', '<=', $today))
            ->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $today))
            ->orderBy('sort')->orderBy('id');
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Berapa kali dipakai. Pesanan yang dibatalkan mengembalikan jatahnya. */
    public function usedCount(?Member $member = null): int
    {
        return $this->orders()->where('status', '!=', OrderStatus::Batal)->when($member, fn ($q) => $q->where('member_id', $member->id))->count();
    }

    /** Isi voucher dalam satu kalimat untuk daftar di panel. */
    public function summary(): string
    {
        $parts = [match ($this->kind) {
            'persen' => "Potongan {$this->amount}%".($this->max_discount ? ' sampai '.rupiah($this->max_discount) : ''),
            'ongkir' => 'Potongan ongkir '.rupiah($this->amount),
            default => 'Potongan '.rupiah($this->amount),
        }];
        if ($this->min_subtotal) {
            $parts[] = 'belanja '.rupiah($this->min_subtotal);
        }
        if ($this->min_drinks) {
            $parts[] = "paling sedikit {$this->min_drinks} minuman";
        }
        if ($this->from_time && $this->to_time) {
            $parts[] = 'pukul '.jam($this->from_time).' sampai '.jam($this->to_time);
        }
        if ($this->methods) {
            $parts[] = mb_strtolower(implode(' atau ', array_map(fn (string $m) => OrderMethod::from($m)->label(), $this->methods)));
        }
        if ($this->is_first_order) {
            $parts[] = 'pesanan pertama';
        }
        if ($this->is_group) {
            $parts[] = 'pesan bareng';
        }
        if ($this->ends_on) {
            $parts[] = 'sampai '.tanggal($this->ends_on, 'D MMMM YYYY');
        }
        if (! $this->is_public) {
            $parts[] = 'tidak tampil di daftar';
        }

        return implode(', ', $parts).'.';
    }
}
