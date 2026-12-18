<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\ResourceServer\Contracts;

/**
 * The public keys access tokens are signed with, as PEM, keyed by `kid`.
 */
interface SigningKeys
{
    /**
     * @return array<string, string>
     */
    public function keys(): array;
}
