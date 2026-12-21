<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Support;

use SensitiveParameter;

/**
 * What an approval is bound to (D-004, criterion 3): an HMAC-SHA256, keyed
 * by the app key, of the RFC 8785 canonical JSON of the action key, the
 * holder, the title and summary shown and the parameters the work runs
 * with. Any change to any of them is a different binding, so an approval
 * covers exactly what its holder saw.
 */
final class ApprovalBinding
{
    /**
     * @param  array<string, string>  $summary
     * @param  array<array-key, mixed>  $parameters
     */
    public static function of(string $action, int|string $holder, string $title, array $summary, #[SensitiveParameter] array $parameters): string
    {
        $key = config('app.key');

        return hash_hmac('sha256', 'guardian-approval|'.CanonicalJson::encode([
            'action' => $action,
            'holder' => (string) $holder,
            'parameters' => $parameters,
            'summary' => $summary,
            'title' => $title,
        ]), is_string($key) ? $key : '');
    }

    /**
     * The binding's 32 raw bytes, as a passkey challenge carries them.
     */
    public static function bytes(string $binding): string
    {
        $bytes = hex2bin($binding);

        return $bytes === false ? '' : $bytes;
    }
}
