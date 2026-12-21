<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Input for RecordOAuthGrantAction: who approved which client, for which
 * scopes and resources. Written by the authorization flow only.
 */
final readonly class RecordOAuthGrantData extends Data
{
    /**
     * @param  list<string>  $scopes
     * @param  list<string>  $resources
     */
    public function __construct(
        public string $user,
        public string $client,
        public array $scopes = [],
        public array $resources = [],
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'user' => ['required', 'string', 'max:64'],
            'client' => ['required', 'string', 'max:100'],
            'scopes' => ['sometimes', 'array'],
            'scopes.*' => ['string', 'max:255'],
            'resources' => ['sometimes', 'array'],
            'resources.*' => ['string', 'max:2048'],
        ];
    }
}
