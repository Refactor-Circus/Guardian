<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Guardian\Domains\OAuth\Actions\RegisterOAuthClientAction;
use RefactorCircus\Guardian\Domains\OAuth\Data\RegisterOAuthClientData;
use RefactorCircus\Keystone\Packages\PackageRegistry;

/**
 * RFC 7591 dynamic client registration, under Guardian's policy; not
 * found while `guardian.oauth.registration.enabled` is off. With
 * `guardian.oauth.registration.initial_access_token` set, the caller must
 * send it as a bearer token (§3); errors are §3.2.2 bodies.
 */
final class RegisterOAuthClientRequest extends ProtocolRequest
{
    public function authorize(): bool
    {
        abort_unless(app(PackageRegistry::class)->get('guardian')->active('oauth-registration'), 404);

        $expected = config('guardian.oauth.registration.initial_access_token');

        if (is_string($expected) && $expected !== '' && ! hash_equals($expected, (string) $this->bearerToken())) {
            throw new HttpResponseException(self::error('invalid_token', 'A valid initial access token is required.', 401, ['WWW-Authenticate' => 'Bearer error="invalid_token"']));
        }

        return true;
    }

    public function rules(): array
    {
        return RegisterOAuthClientData::rules();
    }

    public function persist(): JsonResponse
    {
        try {
            $registered = app(RegisterOAuthClientAction::class)->execute(RegisterOAuthClientData::fromValidated($this->validated()));
        } catch (ValidationException $exception) {
            return self::error('invalid_client_metadata', (string) collect($exception->errors())->flatten()->first());
        }

        $client = $registered->client;
        $confidential = $registered->plainSecret !== null;

        return new JsonResponse(array_filter([
            'client_id' => $client->id,
            'client_secret' => $registered->plainSecret,
            'client_secret_expires_at' => $confidential ? 0 : null,
            'client_id_issued_at' => $client->createdAt?->getTimestamp() ?? time(),
            'client_name' => $client->name,
            'redirect_uris' => $client->redirectUris,
            'grant_types' => ['authorization_code', 'refresh_token'],
            'response_types' => ['code'],
            'token_endpoint_auth_method' => $confidential ? $this->string('token_endpoint_auth_method')->toString() : 'none',
            'scope' => implode(' ', $client->profile->scopes ?? []),
            'client_uri' => $client->profile?->client_uri,
            'logo_uri' => $client->profile?->logo_uri,
        ], fn (mixed $value): bool => $value !== null), 201, ['Cache-Control' => 'no-store'], JSON_UNESCAPED_SLASHES);
    }

    protected function errorFor(Validator $validator): string
    {
        foreach (array_keys($validator->errors()->messages()) as $field) {
            if (str_starts_with($field, 'redirect_uris')) {
                return 'invalid_redirect_uri';
            }
        }

        return 'invalid_client_metadata';
    }
}
