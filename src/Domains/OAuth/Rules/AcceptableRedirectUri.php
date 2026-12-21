<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use RefactorCircus\Guardian\Domains\OAuth\Support\RedirectUris;

/**
 * A redirect URI a client may register (`RedirectUris`), against
 * `guardian.oauth.registration.redirect_hosts` and `custom_schemes`. Staff
 * may register any HTTPS host (`$anyHttpsHost`); self-registration only
 * the listed ones.
 */
final readonly class AcceptableRedirectUri implements ValidationRule
{
    public function __construct(private bool $anyHttpsHost = false) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $hosts = config('guardian.oauth.registration.redirect_hosts');
        $schemes = config('guardian.oauth.registration.custom_schemes');

        if (! is_string($value) || ! RedirectUris::isAcceptable(
            $value,
            array_values(array_filter(is_array($hosts) ? $hosts : [], is_string(...))),
            $this->anyHttpsHost,
            array_values(array_filter(is_array($schemes) ? $schemes : [], is_string(...))),
        )) {
            $fail('The :attribute is not a redirect URI this server accepts.');
        }
    }
}
