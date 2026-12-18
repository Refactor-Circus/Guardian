<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Services;

use Illuminate\Contracts\Container\Container;
use RefactorCircus\Guardian\Domains\Approval\Contracts\ApprovalMethod;

/**
 * The methods that can approve, by name (criterion 10): Guardian's
 * `passkey`, `totp`, `email` and `sms`, and any a host registers. A name
 * registered again replaces the earlier method.
 */
final class ApprovalMethods
{
    /**
     * @var array<string, ApprovalMethod|class-string<ApprovalMethod>>
     */
    private array $methods = [];

    public function __construct(private readonly Container $container) {}

    /**
     * @param  ApprovalMethod|class-string<ApprovalMethod>  $method
     */
    public function register(string $name, ApprovalMethod|string $method): void
    {
        $this->methods[$name] = $method;
    }

    public function has(string $name): bool
    {
        return isset($this->methods[$name]);
    }

    public function get(string $name): ?ApprovalMethod
    {
        $method = $this->methods[$name] ?? null;

        if (is_string($method)) {
            $method = $this->container->make($method);
        }

        return $method instanceof ApprovalMethod ? $method : null;
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_keys($this->methods);
    }
}
