<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\TwoFactor\Exceptions;

use RefactorCircus\Guardian\Exceptions\GuardianException;
use Throwable;

/**
 * A one-time code could not be sent: the SMS provider refused or could not
 * be reached, no transport is configured, or the mailer would only log or
 * hold the message (criteria 16, 30, 32). Callers fail closed on it. The
 * message never holds the code or the full destination.
 */
final class OneTimeCodeDeliveryException extends GuardianException
{
    protected int $status = 503;

    public static function smsFailed(string $reason, ?Throwable $previous = null): self
    {
        return new self('The text message could not be sent: '.$reason, (int) $previous?->getCode(), $previous);
    }

    public static function noSmsTransport(): self
    {
        return new self('No SMS transport is configured: set [guardian.delivery.sms.driver].');
    }

    public static function unknownSmsDriver(string $driver): self
    {
        return new self("Unknown SMS driver [{$driver}]: use null, twilio, or a class implementing SmsTransport.");
    }

    public static function twilioNotConfigured(string $key): self
    {
        return new self("The Twilio SMS driver needs [guardian.delivery.sms.twilio.{$key}].");
    }

    public static function unsafeMailer(string $mailer): self
    {
        return new self("Codes are not sent through the [{$mailer}] mailer in production: it would log or drop them. Configure a real mailer.");
    }
}
