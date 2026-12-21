<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\TwoFactor\Support;

use InvalidArgumentException;

/**
 * Numeric one-time codes, drawn from the CSPRNG (`random_int`), as NIST SP
 * 800-63B-4 asks of out-of-band secrets. Shared by two-factor's sign-in
 * codes, approval codes and destination checks (each keeps its own table).
 */
final class Digits
{
    /**
     * A code of `$length` digits, leading zeros kept.
     *
     * @throws InvalidArgumentException for a length outside 4 to 12
     */
    public static function random(int $length = 6): string
    {
        if ($length < 4 || $length > 12) {
            throw new InvalidArgumentException('A one-time code has 4 to 12 digits.');
        }

        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= (string) random_int(0, 9);
        }

        return $code;
    }

    /**
     * Whether a string is a code of exactly `$length` digits.
     */
    public static function matches(string $code, int $length): bool
    {
        return strlen($code) === $length && ctype_digit($code);
    }
}
