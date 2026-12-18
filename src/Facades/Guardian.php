<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \RefactorCircus\Guardian\Guardian label(string $class, \Closure $label)
 * @method static \RefactorCircus\Guardian\Guardian protectResource(\RefactorCircus\Guardian\Domains\ResourceServer\Support\ProtectedResource $resource)
 * @method static array<string, \RefactorCircus\Guardian\Domains\ResourceServer\Support\ProtectedResource> resources()
 * @method static \RefactorCircus\Guardian\Guardian oauthScopes(array<string, string> $scopes)
 *
 * @see \RefactorCircus\Guardian\Guardian
 */
class Guardian extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \RefactorCircus\Guardian\Guardian::class;
    }
}
