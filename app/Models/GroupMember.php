<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['group_order_id', 'key_hash', 'name', 'is_host', 'is_ready', 'items'])]
class GroupMember extends Model
{
    protected function casts(): array
    {
        return ['is_host' => 'boolean', 'is_ready' => 'boolean', 'items' => 'array'];
    }
}
