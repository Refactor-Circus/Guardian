<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Data;

use Carbon\CarbonImmutable;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthClientModel;

/**
 * One OAuth client as staff see it: Passport's client (never its secret)
 * with Guardian's profile, when it has one.
 */
final readonly class OAuthClientSummary
{
    /**
     * @param  list<string>  $redirectUris
     * @param  list<string>  $grantTypes
     */
    public function __construct(
        public string $id,
        public string $name,
        public array $redirectUris,
        public array $grantTypes,
        public bool $confidential,
        public bool $revoked,
        public ?OAuthClientModel $profile,
        public ?CarbonImmutable $createdAt,
    ) {}
}
