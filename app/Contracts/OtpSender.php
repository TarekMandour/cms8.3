<?php

namespace App\Contracts;

/**
 * Delivers a one-time code to a phone number or an email address.
 *
 * Bind your SMS / WhatsApp provider to this interface in AppServiceProvider;
 * until then the code is only written to the log.
 */
interface OtpSender
{
    public function send(string $identifier, string $code): void;
}
