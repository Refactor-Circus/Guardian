<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Session\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\Session\Models\DeviceModel;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ForgetDeviceAction` threw after it announced
 * `DeviceForgettingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class DeviceForgettingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public DeviceModel $device,
    ) {}
}
