<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthGrantsListedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthGrantsListingActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthGrantsListingFailedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthGrantModel;
use RefactorCircus\Guardian\Domains\OAuth\Services\Grants;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ListOAuthGrantsAction extends Action
{
    public function __construct(private readonly Grants $grants) {}

    /**
     * The signed-in user's connected apps: their live grants, newest
     * approval first, with each client's name.
     *
     * @return list<OAuthGrantModel>
     */
    protected function handle(Authenticatable $user): array
    {
        OAuthGrantsListingActionEvent::dispatch($user);

        try {
            $grants = $this->grants->live($user);
        } catch (Throwable $exception) {
            OAuthGrantsListingFailedActionEvent::dispatch($exception, $user);

            throw $exception;
        }

        OAuthGrantsListedActionEvent::dispatch($user);

        return $grants;
    }
}
