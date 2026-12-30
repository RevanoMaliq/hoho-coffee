<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Satu baris buku catatan kartu setia. */
#[Fillable(['member_id', 'order_id', 'windows', 'rewards', 'note', 'created_at'])]
class Stamp extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['windows' => 'integer', 'rewards' => 'integer', 'created_at' => 'immutable_datetime'];
    }
}
