<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\OAuth\Data\CreateOAuthClientData;
use RefactorCircus\Guardian\Domains\OAuth\Data\RegisteredOAuthClient;
use RefactorCircus\Guardian\Domains\OAuth\Enums\ClientRegistration;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientCreatedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientCreatingActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientCreatingFailedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthClientModel;
use RefactorCircus\Guardian\Domains\OAuth\Passport\PassportClients;
use RefactorCircus\Guardian\Domains\OAuth\Services\OAuthLog;
use RefactorCircus\Guardian\Domains\SecurityEvent\Enums\SecurityEventType;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class CreateOAuthClientAction extends Action
{
    public function __construct(
        private readonly PassportClients $clients,
        private readonly OAuthLog $log,
    ) {}

    /**
     * Register an authorization-code client for staff, with a profile
     * holding exactly the given scopes. A confidential client's secret is
     * in the answer only. Recorded as `oauth.client_registered`.
     */
    protected function handle(CreateOAuthClientData $data, ?Authenticatable $actor = null): RegisteredOAuthClient
    {
        OAuthClientCreatingActionEvent::dispatch($data);

        try {
            [$registered, $profile] = DB::transaction(function () use ($data, $actor): array {
                $registered = $this->clients->create($data->name, $data->redirectUris, $data->confidential);

                $profile = OAuthClientModel::query()->create([
                    'client_id' => $registered->client->id,
                    'scopes' => $data->scopes,
                    'registration_method' => ClientRegistration::Staff,
                    'can_introspect' => $data->canIntrospect,
                ]);

                $this->log->record(SecurityEventType::OAuthClientRegistered, null, ['client' => $registered->client->id, 'method' => ClientRegistration::Staff->value], $actor);

                return [$registered, $profile];
            });
        } catch (Throwable $exception) {
            OAuthClientCreatingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        OAuthClientCreatedActionEvent::dispatch($profile);

        return new RegisteredOAuthClient($this->clients->find($registered->client->id) ?? $registered->client, $registered->plainSecret);
    }
}
