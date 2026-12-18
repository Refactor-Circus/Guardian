<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Concerns;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use RefactorCircus\Guardian\Support\Users;

/**
 * What an HTTP request or MCP call about OAuth clients and grants names:
 * the signed-in user, a grant or client id, or a user by key. Answered with
 * `guardian.oauth.manage` where it is about clients or another user.
 */
trait NamesOAuthSubjects
{
    private (Model&Authenticatable)|null $namedUser = null;

    /**
     * An argument the caller sent.
     */
    abstract protected function argument(string $key): mixed;

    abstract protected function actor(): ?Model;

    protected function ability(): string
    {
        return 'guardian.oauth.manage';
    }

    /**
     * @throws AuthenticationException for a guest
     */
    protected function signedIn(): Model&Authenticatable
    {
        $actor = $this->actor();

        return $actor instanceof Authenticatable ? $actor : throw new AuthenticationException;
    }

    protected function actingUser(): ?Authenticatable
    {
        $actor = $this->actor();

        return $actor instanceof Authenticatable ? $actor : null;
    }

    protected function named(string $key): string
    {
        $value = $this->argument($key);

        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * The user the `user` argument names.
     */
    protected function namedUser(): Model&Authenticatable
    {
        if ($this->namedUser !== null) {
            return $this->namedUser;
        }

        $key = $this->argument('user');
        $user = is_int($key) || is_string($key) ? app(Users::class)->find($key) : null;

        if (! $user instanceof Authenticatable) {
            throw (new ModelNotFoundException)->setModel(app(Users::class)->model());
        }

        return $this->namedUser = $user;
    }
}
