<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Sso\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Sso\Data\ListSsoConnectionsData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ListSsoConnectionsAction` threw after it announced
 * `SsoConnectionsListingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class SsoConnectionsListingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ListSsoConnectionsData $filters,
    ) {}
}
