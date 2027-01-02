<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Token\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Token\Data\IssueTokenData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `IssueTokenAction` threw after it announced `TokenIssuingActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class TokenIssuingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public Authenticatable $user,
        public IssueTokenData $data,
    ) {}
}
