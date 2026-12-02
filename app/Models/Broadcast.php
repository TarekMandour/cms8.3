<?php

namespace App\Models;

use App\Support\Html;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Broadcast extends Model
{
    public const AUDIENCE_USERS = 'users';

    public const AUDIENCE_ADMINS = 'admins';

    public const AUDIENCE_ALL = 'all';

    public const AUDIENCE_ADMIN_ROLES = 'admin_roles';

    public const AUDIENCE_ADMIN_PERMISSIONS = 'admin_permissions';

    public const AUDIENCES = [
        self::AUDIENCE_USERS,
        self::AUDIENCE_ADMINS,
        self::AUDIENCE_ALL,
        self::AUDIENCE_ADMIN_ROLES,
        self::AUDIENCE_ADMIN_PERMISSIONS,
    ];

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected function body(): Attribute
    {
        return Attribute::set(fn (?string $value) => Html::clean($value));
    }

    protected function casts(): array
    {
        return [
            'channels' => 'array',
            'audience_filter' => 'array',
            'sent_at' => 'datetime',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
