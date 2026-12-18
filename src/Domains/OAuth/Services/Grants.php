<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthGrantModel;
use RefactorCircus\Guardian\Domains\OAuth\Passport\PassportClients;
use RefactorCircus\Guardian\Domains\OAuth\Passport\PassportTokens;
use RefactorCircus\Guardian\Domains\SecurityEvent\Enums\SecurityEventType;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\UserKeys;

/**
 * The grant record's reads and its revocation, shared by the user's and
 * staff's grant actions and by refresh-token reuse.
 */
final class Grants
{
    public function __construct(
        private readonly PassportTokens $tokens,
        private readonly PassportClients $clients,
        private readonly OAuthLog $log,
    ) {}

    /**
     * A user's live grants, newest approval first, each with its client's
     * name set as `client_name`.
     *
     * @return list<OAuthGrantModel>
     */
    public function live(Authenticatable $user): array
    {
        $grants = OAuthGrantModel::query()->ownedBy(UserKeys::of($user))->active()->latest('last_approved_at')->get();
        $names = $this->clients->names(array_values(array_unique($grants->pluck('client_id')->map(fn (mixed $id): string => (string) $id)->all())));

        return array_values($grants->each(fn (OAuthGrantModel $grant) => $grant->setAttribute('client_name', $names[$grant->client_id] ?? null))->all());
    }

    /**
     * Revoke the grant and every access and refresh token of its user and
     * client; recorded as `oauth.grant_revoked`.
     */
    public function revoke(OAuthGrantModel $grant, ?Authenticatable $actor = null, string $reason = 'revoked'): void
    {
        $count = $this->tokens->revoke($grant->client_id, (string) $grant->user_id);

        $grant->forceFill(['revoked_at' => now()])->save();

        $this->log->record(SecurityEventType::OAuthGrantRevoked, $grant->user_id, ['client' => $grant->client_id, 'tokens' => $count, 'reason' => $reason], $actor);
    }
}
