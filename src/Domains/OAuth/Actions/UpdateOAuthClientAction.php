<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Guardian\Domains\OAuth\Data\OAuthClientSummary;
use RefactorCircus\Guardian\Domains\OAuth\Data\UpdateOAuthClientData;
use RefactorCircus\Guardian\Domains\OAuth\Enums\ClientRegistration;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientUpdatedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientUpdatingActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientUpdatingFailedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthClientModel;
use RefactorCircus\Guardian\Domains\OAuth\Passport\PassportClients;
use RefactorCircus\Guardian\Domains\OAuth\Services\OAuthLog;
use RefactorCircus\Guardian\Domains\SecurityEvent\Enums\SecurityEventType;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Keystone\Data\Missing;
use Throwable;

final class UpdateOAuthClientAction extends Action
{
    public function __construct(
        private readonly PassportClients $clients,
        private readonly OAuthLog $log,
    ) {}

    /**
     * Change a client's name, redirect URIs, scopes or introspection right.
     * A client with no profile gets one (`adopted`) when scopes or the
     * introspection right are given. Narrowing scopes does not touch tokens
     * already issued. Recorded as `oauth.client_updated`.
     *
     * @throws ValidationException
     */
    protected function handle(string $clientId, UpdateOAuthClientData $data, ?Authenticatable $actor = null): OAuthClientSummary
    {
        OAuthClientUpdatingActionEvent::dispatch($clientId, $data);

        try {
            DB::transaction(function () use ($clientId, $data, $actor): void {
                $client = $this->clients->find($clientId) ?? throw ValidationException::withMessages(['client' => __('guardian::guardian.oauth_unknown_client')]);

                if (! $data->name instanceof Missing || ! $data->redirectUris instanceof Missing) {
                    $this->clients->update(
                        $clientId,
                        $data->name instanceof Missing ? $client->name : $data->name,
                        $data->redirectUris instanceof Missing ? $client->redirectUris : $data->redirectUris,
                    );
                }

                if (! $data->scopes instanceof Missing || ! $data->canIntrospect instanceof Missing) {
                    $profile = OAuthClientModel::query()->where('client_id', $clientId)->lockForUpdate()->first()
                        ?? new OAuthClientModel(['client_id' => $clientId, 'scopes' => [], 'registration_method' => ClientRegistration::Adopted]);

                    if (! $data->scopes instanceof Missing) {
                        $profile->scopes = $data->scopes;
                    }

                    if (! $data->canIntrospect instanceof Missing) {
                        $profile->can_introspect = $data->canIntrospect;
                    }

                    $profile->save();
                }

                $this->log->record(SecurityEventType::OAuthClientUpdated, null, ['client' => $clientId], $actor);
            });
        } catch (Throwable $exception) {
            OAuthClientUpdatingFailedActionEvent::dispatch($exception, $clientId, $data);

            throw $exception;
        }

        OAuthClientUpdatedActionEvent::dispatch($clientId);

        return $this->clients->find($clientId) ?? throw ValidationException::withMessages(['client' => __('guardian::guardian.oauth_unknown_client')]);
    }
}
