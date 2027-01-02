<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Sso\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\Sso\Events\SsoConnectionDeletedActionEvent;
use RefactorCircus\Guardian\Domains\Sso\Events\SsoConnectionDeletingActionEvent;
use RefactorCircus\Guardian\Domains\Sso\Events\SsoConnectionDeletingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Sso\Models\SsoConnectionModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class DeleteSsoConnectionAction extends Action
{
    /**
     * Remove a connection and its linked identities. Accounts stay.
     */
    protected function handle(SsoConnectionModel $connection): void
    {
        SsoConnectionDeletingActionEvent::dispatch($connection);

        try {
            DB::transaction(fn () => $connection->delete());
        } catch (Throwable $exception) {
            SsoConnectionDeletingFailedActionEvent::dispatch($exception, $connection);

            throw $exception;
        }

        SsoConnectionDeletedActionEvent::dispatch($connection);
    }
}
