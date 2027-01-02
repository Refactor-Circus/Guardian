<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Sso\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Sso\Data\ListSsoIdentitiesData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ListSsoIdentitiesAction` threw after it announced
 * `SsoIdentitiesListingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class SsoIdentitiesListingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ListSsoIdentitiesData $filters,
    ) {}
}
