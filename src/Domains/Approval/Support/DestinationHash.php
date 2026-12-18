<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Support;

use SensitiveParameter;

/**
 * A keyed hash of a destination (an email address, lower-cased, or a phone
 * number), so sends per destination are counted and a verified destination
 * is found without storing or comparing it in the clear.
 */
final class DestinationHash
{
    public static function of(string $type, #[SensitiveParameter] string $destination): string
    {
        $key = config('app.key');
        $normalised = $type === 'email' ? mb_strtolower(trim($destination)) : preg_replace('/[^\d+]/', '', $destination);

        return hash_hmac('sha256', 'guardian-destination|'.$type.'|'.$normalised, is_string($key) ? $key : '');
    }
}
