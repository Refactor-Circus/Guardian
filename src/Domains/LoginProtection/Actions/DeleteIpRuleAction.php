<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\LoginProtection\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\LoginProtection\Events\IpRuleDeletedActionEvent;
use RefactorCircus\Guardian\Domains\LoginProtection\Events\IpRuleDeletingActionEvent;
use RefactorCircus\Guardian\Domains\LoginProtection\Events\IpRuleDeletingFailedActionEvent;
use RefactorCircus\Guardian\Domains\LoginProtection\Models\IpRuleModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class DeleteIpRuleAction extends Action
{
    /**
     * Delete an IP rule (criterion 52); the cached rules are forgotten.
     */
    protected function handle(IpRuleModel $rule): void
    {
        IpRuleDeletingActionEvent::dispatch($rule);

        try {
            DB::transaction(fn (): ?bool => $rule->delete());
        } catch (Throwable $exception) {
            IpRuleDeletingFailedActionEvent::dispatch($exception, $rule);

            throw $exception;
        }

        IpRuleDeletedActionEvent::dispatch($rule);
    }
}
