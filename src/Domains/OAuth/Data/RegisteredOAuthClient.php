<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Data;

/**
 * A client just made, with its secret in plain text: answered once, never
 * stored or logged in clear (Passport keeps a hash).
 */
final readonly class RegisteredOAuthClient
{
    public function __construct(
        public OAuthClientSummary $client,
        public ?string $plainSecret,
    ) {}
}
