<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Services;

use Illuminate\Contracts\Container\Container;
use RefactorCircus\Guardian\Domains\Approval\Contracts\ApprovalDefinition;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalMethodStrength;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\InvalidApprovalDefinitionException;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\UnknownApprovalDefinitionException;

/**
 * The registered approval definitions, by action key (criterion 1).
 * Registered from service providers at boot; a key is checked and taken
 * once, and registering the same class again changes nothing.
 */
final class ApprovalDefinitions
{
    public const string KEY_PATTERN = '/^[a-z0-9]+(?:[._-][a-z0-9]+)*$/';

    /**
     * @var array<string, ApprovalDefinition>
     */
    private array $definitions = [];

    public function __construct(
        private readonly Container $container,
        private readonly ApprovalMethods $methods,
    ) {}

    /**
     * @param  ApprovalDefinition|class-string<ApprovalDefinition>  $definition
     *
     * @throws InvalidApprovalDefinitionException
     */
    public function register(ApprovalDefinition|string $definition): ApprovalDefinition
    {
        if (is_string($definition)) {
            $resolved = $this->container->make($definition);
            $definition = $resolved instanceof ApprovalDefinition ? $resolved : throw InvalidApprovalDefinitionException::badKey($definition);
        }

        $key = $definition->key();

        if (strlen($key) > 64 || preg_match(self::KEY_PATTERN, $key) !== 1) {
            throw InvalidApprovalDefinitionException::badKey($key);
        }

        if (trim($definition->title()) === '') {
            throw InvalidApprovalDefinitionException::noTitle($key);
        }

        $minimum = $definition->minimumMethod();

        if ($minimum !== null && ApprovalMethodStrength::tryFrom($minimum) === null && ! $this->methods->has($minimum)) {
            throw InvalidApprovalDefinitionException::unknownMethod($key, $minimum);
        }

        $existing = $this->definitions[$key] ?? null;

        if ($existing !== null && $existing::class !== $definition::class) {
            throw InvalidApprovalDefinitionException::taken($key, $existing::class);
        }

        return $this->definitions[$key] = $existing ?? $definition;
    }

    public function has(string $key): bool
    {
        return isset($this->definitions[$key]);
    }

    /**
     * @throws UnknownApprovalDefinitionException
     */
    public function get(string $key): ApprovalDefinition
    {
        return $this->definitions[$key] ?? throw UnknownApprovalDefinitionException::forKey($key);
    }

    /**
     * Every registered key, sorted.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        $keys = array_keys($this->definitions);
        sort($keys);

        return $keys;
    }

    /**
     * @return array<string, ApprovalDefinition>
     */
    public function all(): array
    {
        return $this->definitions;
    }
}
