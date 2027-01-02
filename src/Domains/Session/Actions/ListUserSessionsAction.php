<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Session\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use RefactorCircus\Guardian\Domains\Session\Data\ListSessionsData;
use RefactorCircus\Guardian\Domains\Session\Events\UserSessionsListedActionEvent;
use RefactorCircus\Guardian\Domains\Session\Events\UserSessionsListingActionEvent;
use RefactorCircus\Guardian\Domains\Session\Events\UserSessionsListingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Session\Models\SessionModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\UserKeys;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ListUserSessionsAction extends Action
{
    /**
     * Another user's sessions still active, for an admin, most recently active
     * first (criterion 38).
     *
     * @return LengthAwarePaginator<int, SessionModel>
     */
    protected function handle(Authenticatable $user, ListSessionsData $filters = new ListSessionsData): LengthAwarePaginator
    {
        UserSessionsListingActionEvent::dispatch($user, $filters);

        try {
            $sessions = SessionModel::query()->activeFor(UserKeys::of($user))->with('device')
                ->latest('last_active_at')->latest('id')
                ->paginate($filters->perPage, ['*'], 'page', $filters->page);
        } catch (Throwable $exception) {
            UserSessionsListingFailedActionEvent::dispatch($exception, $user, $filters);

            throw $exception;
        }

        UserSessionsListedActionEvent::dispatch($user, $filters);

        return $sessions;
    }
}
