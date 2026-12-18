<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Services;

use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthClientModel;

/**
 * The scopes a client may be granted. A client Guardian registered has a
 * profile whose list is never null; a revoked one may be granted nothing.
 * A client with no profile (made before Guardian, or by `passport:client`)
 * gets `guardian.oauth.clients.unprofiled_scopes`: a list, or null to keep
 * Passport's own rule for those legacy clients only.
 */
final class ClientScopes
{
    public function __construct(private readonly Repository $config) {}

    /**
     * @return list<string>|null null when Guardian does not narrow
     */
    public function allowed(string $clientId): ?array
    {
        $profile = OAuthClientModel::query()->where('client_id', $clientId)->first();

        if ($profile !== null) {
            return $profile->revoked_at === null ? $profile->scopes : [];
        }

        $unprofiled = $this->config->get('guardian.oauth.clients.unprofiled_scopes');

        return is_array($unprofiled) ? array_values(array_filter($unprofiled, is_string(...))) : null;
    }
}
