<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Password\Actions;

use RefactorCircus\Guardian\Domains\Password\Data\PasswordPolicySettings;
use RefactorCircus\Guardian\Domains\Password\Events\PasswordPolicyShowingActionEvent;
use RefactorCircus\Guardian\Domains\Password\Events\PasswordPolicyShowingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Password\Events\PasswordPolicyShownActionEvent;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ShowPasswordPolicyAction extends Action
{
    /**
     * The active password rules, for UIs (criterion 43).
     */
    protected function handle(): PasswordPolicySettings
    {
        PasswordPolicyShowingActionEvent::dispatch();

        try {
            $settings = PasswordPolicySettings::fromConfig();
        } catch (Throwable $exception) {
            PasswordPolicyShowingFailedActionEvent::dispatch($exception);

            throw $exception;
        }

        PasswordPolicyShownActionEvent::dispatch($settings);

        return $settings;
    }
}
