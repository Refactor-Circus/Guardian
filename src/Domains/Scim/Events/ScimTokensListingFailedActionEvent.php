<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Scim\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Scim\Data\ListScimTokensData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Roster\Domains\Organization\Models\OrganizationModel;
use Throwable;

/**
 * `ListScimTokensAction` threw after it announced
 * `ScimTokensListingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class ScimTokensListingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public OrganizationModel $organization,
        public ListScimTokensData $filters,
    ) {}
}
