<?php

namespace App\Models;

use App\Support\Html;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasFactory;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected function description(): Attribute
    {
        return Attribute::set(fn (?string $value) => Html::clean($value));
    }
}
