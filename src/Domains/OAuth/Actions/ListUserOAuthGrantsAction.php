<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Guardian\Domains\OAuth\Events\UserOAuthGrantsListedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\UserOAuthGrantsListingActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\UserOAuthGrantsListingFailedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthGrantModel;
use RefactorCircus\Guardian\Domains\OAuth\Services\Grants;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ListUserOAuthGrantsAction extends Action
{
    public function __construct(private readonly Grants $grants) {}

    /**
     * Another user's connected apps, for staff with `guardian.oauth.manage`.
     *
     * @return list<OAuthGrantModel>
     */
    protected function handle(Authenticatable $user): array
    {
        UserOAuthGrantsListingActionEvent::dispatch($user);

        try {
            $grants = $this->grants->live($user);
        } catch (Throwable $exception) {
            UserOAuthGrantsListingFailedActionEvent::dispatch($exception, $user);

            throw $exception;
        }

        UserOAuthGrantsListedActionEvent::dispatch($user);

        return $grants;
    }
}
