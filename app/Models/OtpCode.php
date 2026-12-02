<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class OtpCode extends Model
{
    public const PURPOSE_LOGIN = 'login';

    public const PURPOSE_RESET = 'reset';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    /**
     * Create a fresh code (replacing any earlier one) and return it in clear text.
     */
    public static function issue(string $identifier, string $purpose = self::PURPOSE_LOGIN): string
    {
        $length = (int) config('otp.length');
        $code = str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);

        static::updateOrCreate(
            ['identifier' => $identifier, 'purpose' => $purpose],
            ['code' => Hash::make($code), 'attempts' => 0, 'expires_at' => now()->addMinutes((int) config('otp.ttl'))]
        );

        return $code;
    }

    /**
     * Check a code; a correct code is consumed, too many wrong ones burn it.
     */
    public static function check(string $identifier, string $code, string $purpose = self::PURPOSE_LOGIN): bool
    {
        $otp = static::where('identifier', $identifier)->where('purpose', $purpose)->first();

        if (! $otp) {
            return false;
        }

        if ($otp->expires_at->isPast() || $otp->attempts >= (int) config('otp.max_attempts')) {
            $otp->delete();

            return false;
        }

        if (! Hash::check($code, $otp->code)) {
            $otp->increment('attempts');

            return false;
        }

        $otp->delete();

        return true;
    }
}
