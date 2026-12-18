<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Data;

use Illuminate\Validation\Rule;
use RefactorCircus\Guardian\Domains\OAuth\Rules\AcceptableRedirectUri;
use RefactorCircus\Keystone\Data\Data;

/**
 * Input for RegisterOAuthClientAction: an RFC 7591 §2 client metadata
 * request. Only the authorization-code flow (with refresh tokens) can be
 * registered; `client_secret_basic` / `client_secret_post` only while
 * `guardian.oauth.registration.confidential` is on.
 */
final readonly class RegisterOAuthClientData extends Data
{
    /**
     * @param  list<string>  $redirectUris
     * @param  list<string>  $grantTypes
     */
    public function __construct(
        public array $redirectUris,
        public ?string $clientName = null,
        public string $tokenEndpointAuthMethod = 'none',
        public array $grantTypes = ['authorization_code', 'refresh_token'],
        public ?string $scope = null,
        public ?string $clientUri = null,
        public ?string $logoUri = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        $methods = config('guardian.oauth.registration.confidential') === true ? ['none', 'client_secret_basic', 'client_secret_post'] : ['none'];

        return [
            'redirect_uris' => ['required', 'array', 'min:1', 'max:10'],
            'redirect_uris.*' => ['string', 'max:2048', 'distinct', new AcceptableRedirectUri],
            'client_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'token_endpoint_auth_method' => ['sometimes', 'string', Rule::in($methods)],
            'grant_types' => ['sometimes', 'array', 'min:1'],
            'grant_types.*' => ['string', Rule::in(['authorization_code', 'refresh_token'])],
            'response_types' => ['sometimes', 'array'],
            'response_types.*' => ['string', Rule::in(['code'])],
            'scope' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'client_uri' => ['sometimes', 'nullable', 'string', 'url:https', 'max:2048'],
            'logo_uri' => ['sometimes', 'nullable', 'string', 'url:https', 'max:2048'],
        ];
    }
}
