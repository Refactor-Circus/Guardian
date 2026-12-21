<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Data;

use Illuminate\Validation\Rule;
use RefactorCircus\Guardian\Domains\OAuth\Rules\AcceptableRedirectUri;
use RefactorCircus\Guardian\Domains\OAuth\Services\ScopeCatalog;
use RefactorCircus\Keystone\Data\Data;

/**
 * Input for CreateOAuthClientAction: an authorization-code client staff
 * register: its name, exact redirect URIs (HTTPS, loopback `http`, or a
 * configured private-use scheme), whether it is confidential (gets a
 * secret), the scopes it may be granted (from the catalog) and whether it
 * may introspect tokens.
 */
final readonly class CreateOAuthClientData extends Data
{
    /**
     * @param  list<string>  $redirectUris
     * @param  list<string>  $scopes
     */
    public function __construct(
        public string $name,
        public array $redirectUris,
        public bool $confidential = false,
        public array $scopes = [],
        public bool $canIntrospect = false,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'redirect_uris' => ['required', 'array', 'min:1', 'max:10'],
            'redirect_uris.*' => ['string', 'max:2048', 'distinct', new AcceptableRedirectUri(anyHttpsHost: true)],
            'confidential' => ['sometimes', 'boolean'],
            'scopes' => ['sometimes', 'array'],
            'scopes.*' => ['string', 'distinct', Rule::in(array_keys(app(ScopeCatalog::class)->all()))],
            'can_introspect' => ['sometimes', 'boolean'],
        ];
    }
}
