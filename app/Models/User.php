<?php

namespace App\Models;

use App\Models\Concerns\HasDevices;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'phone', 'password', 'is_active', 'token'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasDevices, HasFactory, Notifiable, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Find a user by the phone number or email they signed up with.
     */
    public static function findByLogin(string $login): ?self
    {
        return static::where(static::loginColumn($login), static::normalizeLogin($login))->first();
    }

    public static function loginColumn(string $login): string
    {
        return filter_var(trim($login), FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
    }

    public static function normalizeLogin(string $login): string
    {
        return static::loginColumn($login) === 'email'
            ? mb_strtolower(trim($login))
            : preg_replace('/[\s\-()]/', '', trim($login));
    }

    public function isVerified(): bool
    {
        return $this->email_verified_at !== null || $this->phone_verified_at !== null;
    }

    public function markVerifiedFor(string $login): void
    {
        $column = static::loginColumn($login) === 'email' ? 'email_verified_at' : 'phone_verified_at';

        $this->forceFill([$column => now()])->save();
    }
}
