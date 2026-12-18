<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Data;

use Illuminate\Validation\Rule;
use RefactorCircus\Guardian\Domains\OAuth\Rules\AcceptableRedirectUri;
use RefactorCircus\Guardian\Domains\OAuth\Services\ScopeCatalog;
use RefactorCircus\Keystone\Data\Data;
use RefactorCircus\Keystone\Data\Missing;

/**
 * Input for UpdateOAuthClientAction: what to change; fields left out are
 * kept. A given `scopes` list replaces the client's.
 */
final readonly class UpdateOAuthClientData extends Data
{
    /**
     * @param  list<string>|Missing  $redirectUris
     * @param  list<string>|Missing  $scopes
     */
    public function __construct(
        public string|Missing $name = new Missing,
        public array|Missing $redirectUris = new Missing,
        public array|Missing $scopes = new Missing,
        public bool|Missing $canIntrospect = new Missing,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'redirect_uris' => ['sometimes', 'array', 'min:1', 'max:10'],
            'redirect_uris.*' => ['string', 'max:2048', 'distinct', new AcceptableRedirectUri(anyHttpsHost: true)],
            'scopes' => ['sometimes', 'array'],
            'scopes.*' => ['string', 'distinct', Rule::in(array_keys(app(ScopeCatalog::class)->all()))],
            'can_introspect' => ['sometimes', 'boolean'],
        ];
    }
}
