<?php

namespace App\Support;

use App\Contracts\OtpSender;
use Illuminate\Support\Facades\Log;

class LogOtpSender implements OtpSender
{
    public function send(string $identifier, string $code): void
    {
        Log::info("OTP for {$identifier}: {$code}");
    }
}
