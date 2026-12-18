<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Enums;

/**
 * The built-in approval methods by strength (NIST SP 800-63B-4): a passkey
 * is phishing-resistant and signs the transaction; TOTP is a separate
 * device; email is out of band; SMS (PSTN) is a restricted authenticator.
 * A `min_method` allows its method and every stronger one.
 */
enum ApprovalMethodStrength: string
{
    case Passkey = 'passkey';
    case Totp = 'totp';
    case Email = 'email';
    case Sms = 'sms';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $method): string => $method->value, self::cases());
    }

    public function rank(): int
    {
        return match ($this) {
            self::Passkey => 40,
            self::Totp => 30,
            self::Email => 20,
            self::Sms => 10,
        };
    }
}
