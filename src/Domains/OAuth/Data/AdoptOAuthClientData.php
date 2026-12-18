<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Data;

use Illuminate\Validation\Rule;
use RefactorCircus\Guardian\Domains\OAuth\Enums\ClientRegistration;
use RefactorCircus\Guardian\Domains\OAuth\Services\ScopeCatalog;
use RefactorCircus\Keystone\Data\Data;

/**
 * Input for AdoptOAuthClientAction: give a client Guardian's profile, with
 * explicit scopes (null: `guardian.oauth.registration.default_scopes`).
 * Staff adopt clients made before Guardian (`adopted`); the Client ID
 * Metadata Document resolver profiles the clients it resolves.
 */
final readonly class AdoptOAuthClientData extends Data
{
    /**
     * @param  list<string>|null  $scopes
     */
    public function __construct(
        public string $client,
        public ?array $scopes = null,
        public ClientRegistration $registration = ClientRegistration::Adopted,
        public ?string $metadataDocumentUrl = null,
        public bool $canIntrospect = false,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'client' => ['required', 'string', 'max:100'],
            'scopes' => ['present', 'array'],
            'scopes.*' => ['string', 'distinct', Rule::in(array_keys(app(ScopeCatalog::class)->all()))],
            'can_introspect' => ['sometimes', 'boolean'],
        ];
    }
}
