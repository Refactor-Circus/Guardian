<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Sso\Actions;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use RefactorCircus\Guardian\Domains\Sso\Concerns\ResolvesOrganizations;
use RefactorCircus\Guardian\Domains\Sso\Data\ListSsoConnectionsData;
use RefactorCircus\Guardian\Domains\Sso\Events\SsoConnectionsListedActionEvent;
use RefactorCircus\Guardian\Domains\Sso\Events\SsoConnectionsListingActionEvent;
use RefactorCircus\Guardian\Domains\Sso\Events\SsoConnectionsListingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Sso\Models\SsoConnectionModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ListSsoConnectionsAction extends Action
{
    use ResolvesOrganizations;

    /**
     * @return LengthAwarePaginator<int, SsoConnectionModel>
     */
    protected function handle(ListSsoConnectionsData $filters = new ListSsoConnectionsData): LengthAwarePaginator
    {
        SsoConnectionsListingActionEvent::dispatch($filters);

        try {
            $query = SsoConnectionModel::query()->with('organization')->withCount('identities');
            $organization = $this->organizationFrom($filters->organization);

            if ($organization !== null) {
                $query->where('organization_id', $organization->getKey());
            }

            $connections = $query->orderBy('name')->orderBy('id')->paginate($filters->perPage, ['*'], 'page', $filters->page);
        } catch (Throwable $exception) {
            SsoConnectionsListingFailedActionEvent::dispatch($exception, $filters);

            throw $exception;
        }

        SsoConnectionsListedActionEvent::dispatch($filters);

        return $connections;
    }
}
