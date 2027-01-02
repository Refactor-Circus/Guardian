<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Guardian\Domains\OAuth\Data\RegisteredOAuthClient;
use RefactorCircus\Guardian\Domains\OAuth\Data\RegisterOAuthClientData;
use RefactorCircus\Guardian\Domains\OAuth\Enums\ClientRegistration;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientRegisteredActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientRegisteringActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthClientRegisteringFailedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthClientModel;
use RefactorCircus\Guardian\Domains\OAuth\Passport\PassportClients;
use RefactorCircus\Guardian\Domains\OAuth\Services\OAuthLog;
use RefactorCircus\Guardian\Domains\SecurityEvent\Enums\SecurityEventType;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class RegisterOAuthClientAction extends Action
{
    public function __construct(
        private readonly PassportClients $clients,
        private readonly OAuthLog $log,
    ) {}

    /**
     * RFC 7591 dynamic client registration under Guardian's policy: an
     * authorization-code client whose profile holds the requested scopes
     * that `registration.allowed_scopes` (or `default_scopes`) permit, or
     * `default_scopes` when it asks none; never an open-ended list.
     * Recorded as `oauth.client_registered`.
     *
     * @throws ValidationException
     */
    protected function handle(RegisterOAuthClientData $data): RegisteredOAuthClient
    {
        OAuthClientRegisteringActionEvent::dispatch($data);

        try {
            $scopes = $this->scopes($data->scope);

            [$registered, $profile] = DB::transaction(function () use ($data, $scopes): array {
                $registered = $this->clients->create(
                    $data->clientName ?? (string) parse_url($data->redirectUris[0], PHP_URL_HOST),
                    $data->redirectUris,
                    $data->tokenEndpointAuthMethod !== 'none',
                );

                $profile = OAuthClientModel::query()->create([
                    'client_id' => $registered->client->id,
                    'scopes' => $scopes,
                    'registration_method' => ClientRegistration::Dynamic,
                    'client_uri' => $data->clientUri,
                    'logo_uri' => $data->logoUri,
                ]);

                $this->log->record(SecurityEventType::OAuthClientRegistered, null, ['client' => $registered->client->id, 'method' => ClientRegistration::Dynamic->value]);

                return [$registered, $profile];
            });
        } catch (Throwable $exception) {
            OAuthClientRegisteringFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        OAuthClientRegisteredActionEvent::dispatch($profile);

        return new RegisteredOAuthClient($this->clients->find($registered->client->id) ?? $registered->client, $registered->plainSecret);
    }

    /**
     * @return list<string>
     *
     * @throws ValidationException
     */
    private function scopes(?string $requested): array
    {
        $defaults = self::strings(config('guardian.oauth.registration.default_scopes'));
        $requested = array_values(array_filter(explode(' ', (string) $requested)));

        if ($requested === []) {
            return $defaults;
        }

        $allowed = array_values(array_unique([...self::strings(config('guardian.oauth.registration.allowed_scopes')), ...$defaults]));
        $scopes = array_values(array_intersect(array_unique($requested), $allowed));

        if ($scopes === []) {
            throw ValidationException::withMessages(['scope' => __('guardian::guardian.oauth_scopes_not_allowed')]);
        }

        return $scopes;
    }

    /**
     * @return list<string>
     */
    private static function strings(mixed $value): array
    {
        return array_values(array_filter(is_array($value) ? $value : [], is_string(...)));
    }
}
