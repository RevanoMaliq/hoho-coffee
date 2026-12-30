<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['store_id', 'weekday', 'opens_at', 'closes_at', 'is_closed'])]
class StoreHour extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['weekday' => 'integer', 'is_closed' => 'boolean'];
    }
}
