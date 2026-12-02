<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Device extends Model
{
    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime'];
    }

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }
}
