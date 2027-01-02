<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Sso\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Sso\Models\SsoConnectionModel;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `LinkSsoIdentityAction` threw after it announced
 * `SsoIdentityLinkingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class SsoIdentityLinkingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public Model $user,
        public SsoConnectionModel $connection,
    ) {}
}
