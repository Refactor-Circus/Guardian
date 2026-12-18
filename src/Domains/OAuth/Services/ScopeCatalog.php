<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Services;

use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Keystone\Authorization\Abilities;

/**
 * Every scope Guardian's authorization server offers (`scopes_supported`):
 * `guardian.oauth.scopes`, those packages add with `Guardian::oauthScopes()`,
 * and, while `guardian.oauth.scopes_from_abilities` is on, every ability
 * defined in Keystone. Registered scopes are code state (a singleton);
 * config and abilities are read on each call.
 */
final class ScopeCatalog
{
    /**
     * @var array<string, string>
     */
    private array $registered = [];

    public function __construct(
        private readonly Repository $config,
        private readonly Abilities $abilities,
    ) {}

    /**
     * @param  array<string, string>  $scopes  scope => description
     */
    public function register(array $scopes): void
    {
        $this->registered = [...$this->registered, ...$scopes];
    }

    /**
     * Scope => description, sorted by scope.
     *
     * @return array<string, string>
     */
    public function all(): array
    {
        $configured = $this->config->get('guardian.oauth.scopes');
        $scopes = [];

        if ($this->config->get('guardian.oauth.scopes_from_abilities') === true) {
            foreach ($this->abilities->all() as $ability => $definition) {
                $scopes[$ability] = $definition['description'];
            }
        }

        foreach (is_array($configured) ? $configured : [] as $scope => $description) {
            if (is_string($scope) && is_string($description)) {
                $scopes[$scope] = $description;
            }
        }

        $scopes = [...$scopes, ...$this->registered];
        ksort($scopes, SORT_STRING);

        return $scopes;
    }

    public function has(string $scope): bool
    {
        return array_key_exists($scope, $this->all());
    }
}
