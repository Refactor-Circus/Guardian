<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \RefactorCircus\Guardian\Domains\Approval\Contracts\ApprovalDefinition define(\RefactorCircus\Guardian\Domains\Approval\Contracts\ApprovalDefinition|string $definition)
 * @method static void method(string $name, \RefactorCircus\Guardian\Domains\Approval\Contracts\ApprovalMethod|string $method)
 * @method static list<string> definitions()
 * @method static mixed run(string $action, \Illuminate\Contracts\Auth\Authenticatable $holder, array<string, mixed> $parameters, \Closure $work, ?\RefactorCircus\Guardian\Domains\Approval\Data\ApprovalAnswer $answer = null, ?\Illuminate\Contracts\Auth\Authenticatable $actor = null)
 *
 * @see \RefactorCircus\Guardian\Domains\Approval\Approvals
 */
class Approvals extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \RefactorCircus\Guardian\Domains\Approval\Approvals::class;
    }
}
