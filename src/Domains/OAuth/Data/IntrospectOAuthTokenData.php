<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Data;

use Illuminate\Validation\Rule;
use RefactorCircus\Keystone\Data\Data;

/**
 * Input for IntrospectOAuthTokenAction (RFC 7662 §2.1): the token and an
 * optional hint at its type.
 */
final readonly class IntrospectOAuthTokenData extends Data
{
    public function __construct(
        public string $token,
        public ?string $tokenTypeHint = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:8192'],
            'token_type_hint' => ['sometimes', 'nullable', 'string', Rule::in(['access_token', 'refresh_token'])],
        ];
    }
}
