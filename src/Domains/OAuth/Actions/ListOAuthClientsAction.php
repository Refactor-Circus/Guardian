<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Guardian\Domains\OAuth\Data\OAuthClientSummary;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientsListedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientsListingActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientsListingFailedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Passport\PassportClients;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ListOAuthClientsAction extends Action
{
    public function __construct(private readonly PassportClients $clients) {}

    /**
     * Every OAuth client, newest first, with its Guardian profile (scopes,
     * how it was registered, whether it may introspect) when it has one.
     * Never a secret.
     *
     * @return list<OAuthClientSummary>
     */
    protected function handle(?Authenticatable $actor = null): array
    {
        OAuthClientsListingActionEvent::dispatch($actor);

        try {
            $clients = $this->clients->all();
        } catch (Throwable $exception) {
            OAuthClientsListingFailedActionEvent::dispatch($exception, $actor);

            throw $exception;
        }

        OAuthClientsListedActionEvent::dispatch($actor);

        return $clients;
    }
}
