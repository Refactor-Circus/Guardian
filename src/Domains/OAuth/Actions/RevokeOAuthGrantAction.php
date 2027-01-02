<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthGrantRevokedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthGrantRevokingActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthGrantRevokingFailedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthGrantModel;
use RefactorCircus\Guardian\Domains\OAuth\Services\Grants;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\UserKeys;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class RevokeOAuthGrantAction extends Action
{
    public function __construct(private readonly Grants $grants) {}

    /**
     * Disconnect one of the user's apps: the grant is revoked with every
     * access and refresh token of that user and client. A grant the user
     * does not hold, or one already revoked, is not found. Recorded as
     * `oauth.grant_revoked`.
     *
     * @throws ModelNotFoundException
     */
    protected function handle(Authenticatable $user, string $grantId, ?Authenticatable $actor = null): void
    {
        OAuthGrantRevokingActionEvent::dispatch($user, $grantId);

        try {
            $grant = DB::transaction(function () use ($user, $grantId, $actor): OAuthGrantModel {
                $grant = OAuthGrantModel::query()->ownedBy(UserKeys::of($user))->active()->whereKey($grantId)->lockForUpdate()->firstOrFail();

                $this->grants->revoke($grant, $actor);

                return $grant;
            });
        } catch (Throwable $exception) {
            OAuthGrantRevokingFailedActionEvent::dispatch($exception, $user, $grantId);

            throw $exception;
        }

        OAuthGrantRevokedActionEvent::dispatch($user, $grant);
    }
}
