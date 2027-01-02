<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\OAuth\Events\UserOAuthGrantsRevokedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\UserOAuthGrantsRevokingActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\UserOAuthGrantsRevokingFailedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthGrantModel;
use RefactorCircus\Guardian\Domains\OAuth\Services\Grants;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\UserKeys;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class RevokeUserOAuthGrantsAction extends Action
{
    public function __construct(private readonly Grants $grants) {}

    /**
     * Disconnect every app of a user, for staff: each live grant is revoked
     * with its tokens, each recorded as `oauth.grant_revoked`. Answers how
     * many grants were live.
     */
    protected function handle(Authenticatable $user, ?Authenticatable $actor = null): int
    {
        UserOAuthGrantsRevokingActionEvent::dispatch($user);

        try {
            $count = DB::transaction(function () use ($user, $actor): int {
                $grants = OAuthGrantModel::query()->ownedBy(UserKeys::of($user))->active()->lockForUpdate()->get();

                foreach ($grants as $grant) {
                    $this->grants->revoke($grant, $actor);
                }

                return $grants->count();
            });
        } catch (Throwable $exception) {
            UserOAuthGrantsRevokingFailedActionEvent::dispatch($exception, $user);

            throw $exception;
        }

        UserOAuthGrantsRevokedActionEvent::dispatch($user, $count);

        return $count;
    }
}
