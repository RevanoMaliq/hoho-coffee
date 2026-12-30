<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\OrderMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Support\Phone;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'token', 'store_id', 'day', 'number', 'store_table_id', 'member_id', 'user_id', 'status', 'method', 'channel', 'customer_name', 'customer_phone', 'table_name',
    'address', 'area', 'distance_km', 'scheduled_at', 'promised_at', 'subtotal', 'reward_discount', 'voucher_discount', 'delivery_fee', 'total', 'voucher_id', 'voucher_code',
    'payment_method', 'payment_status', 'note', 'item_count', 'drink_count', 'is_group', 'is_demo', 'cancel_reason', 'paid_at', 'started_at', 'ready_at', 'completed_at',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    public const CHANNELS = ['web' => 'Website', 'meja' => 'QR meja', 'kasir' => 'Kasir'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class, 'method' => OrderMethod::class, 'payment_method' => PaymentMethod::class, 'payment_status' => PaymentStatus::class,
            'day' => DateOnly::class, 'number' => 'integer', 'distance_km' => 'float', 'subtotal' => 'integer', 'reward_discount' => 'integer', 'voucher_discount' => 'integer',
            'delivery_fee' => 'integer', 'total' => 'integer', 'item_count' => 'integer', 'drink_count' => 'integer', 'is_group' => 'boolean', 'is_demo' => 'boolean',
            'scheduled_at' => 'immutable_datetime', 'promised_at' => 'immutable_datetime', 'paid_at' => 'immutable_datetime', 'started_at' => 'immutable_datetime',
            'ready_at' => 'immutable_datetime', 'completed_at' => 'immutable_datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'token';
    }

    public static function newToken(): string
    {
        return Str::random(40);
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return BelongsTo<Voucher, $this> */
    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    /** @return HasMany<OrderEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->orderBy('id');
    }

    /** @return HasOne<Feedback, $this> */
    public function feedback(): HasOne
    {
        return $this->hasOne(Feedback::class);
    }

    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereIn('status', OrderStatus::openValues());
    }

    /** Pesanan basi yang lupa ditutup tidak ikut. Yang terjadwal dilihat dari jadwalnya, bukan dari kapan dibuatnya. */
    #[Scope]
    protected function recent(Builder $query, int $hours): void
    {
        $since = now()->subHours($hours);
        $query->where(fn (Builder $q) => $q->where('created_at', '>=', $since)->orWhere('scheduled_at', '>=', $since));
    }

    /** Yang harus diracik sekarang. Pesanan terjadwal baru dihitung setengah jam sebelum harus siap. */
    #[Scope]
    protected function inQueue(Builder $query): void
    {
        $query->whereIn('status', OrderStatus::queueValues())->recent(18)
            ->where(fn (Builder $q) => $q->whereNull('scheduled_at')->orWhere('promised_at', '<=', now()->addMinutes(30)));
    }

    /** Penjualan: sudah dibayar dan tidak dibatalkan. */
    #[Scope]
    protected function sold(Builder $query): void
    {
        $query->where('payment_status', PaymentStatus::Lunas)->where('status', '!=', OrderStatus::Batal);
    }

    /** Barista hanya melihat pesanan gerainya sendiri. */
    #[Scope]
    protected function visibleTo(Builder $query, User $user, ?int $storeId = null): void
    {
        if (! $user->role->seesAllStores()) {
            $query->where('store_id', $user->store_id ?? 0);
        } elseif ($storeId) {
            $query->where('store_id', $storeId);
        }
    }

    /** Nomor yang dipanggil barista, mis. "T-042". */
    public function label(): string
    {
        return $this->store->letter.'-'.str_pad((string) $this->number, 3, '0', STR_PAD_LEFT);
    }

    /** Pembeli boleh membatalkan sendiri selama barista belum mulai meracik. */
    public function canBeCancelledByCustomer(): bool
    {
        return in_array($this->status, [OrderStatus::MenungguBayar, OrderStatus::Diterima], true);
    }

    public function phoneDisplay(): string
    {
        return Phone::display($this->customer_phone);
    }
}
