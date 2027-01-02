<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Guardian\Domains\OAuth\Enums\ClientRegistration;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientRevokedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientRevokingActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientRevokingFailedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthClientModel;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthGrantModel;
use RefactorCircus\Guardian\Domains\OAuth\Passport\PassportClients;
use RefactorCircus\Guardian\Domains\OAuth\Passport\PassportTokens;
use RefactorCircus\Guardian\Domains\OAuth\Services\OAuthLog;
use RefactorCircus\Guardian\Domains\SecurityEvent\Enums\SecurityEventType;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class RevokeOAuthClientAction extends Action
{
    public function __construct(
        private readonly PassportClients $clients,
        private readonly PassportTokens $tokens,
        private readonly OAuthLog $log,
    ) {}

    /**
     * Revoke a client: Passport's client, every token it holds and every
     * user's grant to it; its profile is kept, marked revoked, so it is
     * granted nothing should it come back (a metadata-document client
     * resolves again by URL). Recorded as `oauth.client_revoked`.
     *
     * @throws ValidationException
     */
    protected function handle(string $clientId, ?Authenticatable $actor = null): void
    {
        OAuthClientRevokingActionEvent::dispatch($clientId);

        try {
            DB::transaction(function () use ($clientId, $actor): void {
                $profile = OAuthClientModel::query()->where('client_id', $clientId)->lockForUpdate()->first();

                if ($profile === null && ! $this->clients->exists($clientId)) {
                    throw ValidationException::withMessages(['client' => __('guardian::guardian.oauth_unknown_client')]);
                }

                $tokens = $this->tokens->revoke($clientId);
                $this->clients->revoke($clientId);

                OAuthGrantModel::query()->where('client_id', $clientId)->active()->get()
                    ->each(fn (OAuthGrantModel $grant) => $grant->forceFill(['revoked_at' => now()])->save());

                ($profile ?? new OAuthClientModel(['client_id' => $clientId, 'scopes' => [], 'registration_method' => ClientRegistration::Adopted]))
                    ->forceFill(['revoked_at' => now()])->save();

                $this->log->record(SecurityEventType::OAuthClientRevoked, null, ['client' => $clientId, 'tokens' => $tokens], $actor);
            });
        } catch (Throwable $exception) {
            OAuthClientRevokingFailedActionEvent::dispatch($exception, $clientId);

            throw $exception;
        }

        OAuthClientRevokedActionEvent::dispatch($clientId);
    }
}
