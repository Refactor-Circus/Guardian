<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Guardian\Domains\OAuth\Data\AdoptOAuthClientData;
use RefactorCircus\Guardian\Domains\OAuth\Enums\ClientRegistration;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientAdoptedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientAdoptingActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientAdoptingFailedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthClientModel;
use RefactorCircus\Guardian\Domains\OAuth\Passport\PassportClients;
use RefactorCircus\Guardian\Domains\OAuth\Services\OAuthLog;
use RefactorCircus\Guardian\Domains\SecurityEvent\Enums\SecurityEventType;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class AdoptOAuthClientAction extends Action
{
    public function __construct(
        private readonly PassportClients $clients,
        private readonly OAuthLog $log,
    ) {}

    /**
     * Give a client Guardian's profile, so it is granted only the listed
     * scopes (null: `guardian.oauth.registration.default_scopes`). Staff
     * adopt clients Passport already holds; one already profiled is refused.
     * A Client ID Metadata Document client is profiled on first sight, and
     * again (unchanged) if it raced. Recorded as `oauth.client_registered`.
     *
     * @throws ValidationException
     */
    protected function handle(AdoptOAuthClientData $data, ?Authenticatable $actor = null): OAuthClientModel
    {
        OAuthClientAdoptingActionEvent::dispatch($data);

        try {
            $profile = DB::transaction(function () use ($data, $actor): OAuthClientModel {
                $existing = OAuthClientModel::query()->where('client_id', $data->client)->lockForUpdate()->first();

                if ($existing !== null) {
                    if ($data->registration === ClientRegistration::MetadataDocument) {
                        return $existing;
                    }

                    throw ValidationException::withMessages(['client' => __('guardian::guardian.oauth_client_profiled')]);
                }

                if ($data->registration !== ClientRegistration::MetadataDocument && ! $this->clients->exists($data->client)) {
                    throw ValidationException::withMessages(['client' => __('guardian::guardian.oauth_unknown_client')]);
                }

                $defaults = config('guardian.oauth.registration.default_scopes');

                $profile = OAuthClientModel::query()->create([
                    'client_id' => $data->client,
                    'scopes' => array_values($data->scopes ?? array_filter(is_array($defaults) ? $defaults : [], is_string(...))),
                    'registration_method' => $data->registration,
                    'can_introspect' => $data->canIntrospect,
                    'metadata_document_url' => $data->metadataDocumentUrl,
                ]);

                $this->log->record(SecurityEventType::OAuthClientRegistered, null, ['client' => $data->client, 'method' => $data->registration->value], $actor);

                return $profile;
            });
        } catch (Throwable $exception) {
            OAuthClientAdoptingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        OAuthClientAdoptedActionEvent::dispatch($profile);

        return $profile;
    }
}
