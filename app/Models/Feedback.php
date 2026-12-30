<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pendapat pembeli setelah pesanan selesai. Hanya untuk pemilik, tidak dipajang di website. */
#[Fillable(['order_id', 'store_id', 'score', 'tags', 'message'])]
class Feedback extends Model
{
    protected $table = 'feedback';

    public const SCORES = [1 => 'Kurang', 2 => 'Lumayan', 3 => 'Enak'];

    public const TAGS = ['rasa' => 'Rasa', 'cepat' => 'Kecepatan', 'ramah' => 'Keramahan', 'tempat' => 'Tempat', 'kemasan' => 'Kemasan', 'aplikasi' => 'Cara pesan'];

    protected function casts(): array
    {
        return ['score' => 'integer', 'tags' => 'array'];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
