<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Passport;

use Laravel\Passport\Bridge\ScopeRepository;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use RefactorCircus\Guardian\Domains\OAuth\Services\ClientScopes;

/**
 * Passport's scope repository, then narrowed to what Guardian allows the
 * client (`ClientScopes`): a client whose Passport row has no `scopes`
 * column is not handed every scope.
 */
final class GuardianScopeRepository extends ScopeRepository
{
    public function finalizeScopes(
        array $scopes,
        string $grantType,
        ClientEntityInterface $clientEntity,
        ?string $userIdentifier = null,
        ?string $authCodeId = null,
    ): array {
        $scopes = parent::finalizeScopes($scopes, $grantType, $clientEntity, $userIdentifier, $authCodeId);
        $allowed = app(ClientScopes::class)->allowed($clientEntity->getIdentifier());

        if ($allowed === null) {
            return $scopes;
        }

        return array_values(array_filter(
            $scopes,
            fn (ScopeEntityInterface $scope): bool => in_array($scope->getIdentifier(), $allowed, true),
        ));
    }
}
