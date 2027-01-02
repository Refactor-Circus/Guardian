<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Database\Eloquent\Collection;
use RefactorCircus\Guardian\Domains\Approval\Events\VerifiedDestinationsListedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\VerifiedDestinationsListingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\VerifiedDestinationsListingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Models\VerifiedDestinationModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ListVerifiedDestinationsAction extends Action
{
    /**
     * A user's destinations, verified or waiting for their code, oldest
     * first, masked (D-010, criterion 29).
     *
     * @return Collection<int, VerifiedDestinationModel>
     */
    protected function handle(string $user): Collection
    {
        VerifiedDestinationsListingActionEvent::dispatch($user);

        try {
            $destinations = VerifiedDestinationModel::query()->ownedBy($user)->oldest()->oldest('id')->get();
        } catch (Throwable $exception) {
            VerifiedDestinationsListingFailedActionEvent::dispatch($exception, $user);

            throw $exception;
        }

        VerifiedDestinationsListedActionEvent::dispatch($user);

        return $destinations;
    }
}
