<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalAnswer;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalException;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Facades\Approvals;
use RefactorCircus\Guardian\Tests\Fixtures\Approvals\PayoutChangeDefinition;

require_once __DIR__.'/../TwoFactor/helpers.php';

/**
 * Register the payout change fixture, shaped as the test needs.
 */
function definePayoutChange(mixed ...$arguments): PayoutChangeDefinition
{
    $definition = new PayoutChangeDefinition(...$arguments);
    Approvals::define($definition);

    return $definition;
}

/**
 * Run the payout change through the gate: what the work answered, or the
 * approval exception the gate threw. `$ran` counts the work's runs.
 *
 * @param  array<string, mixed>  $parameters
 * @param  array<string, mixed>  $answer
 */
function payoutChange(Authenticatable $holder, array $answer = [], array $parameters = ['account' => 'GB33BUKB20201555555555', 'amount' => '250.00'], ?Authenticatable $actor = null, ?int & $ran = null, string $action = 'payouts.account.change'): mixed
{
    $ran ??= 0;

    try {
        return Approvals::run($action, $holder, $parameters, function () use (&$ran): string {
            $ran++;

            return 'changed';
        }, ApprovalAnswer::fromArray($answer), $actor);
    } catch (ApprovalException $exception) {
        return $exception;
    }
}

/**
 * The approval an exception carried, reloaded.
 */
function approvalOf(ApprovalException $exception): ApprovalModel
{
    return ApprovalModel::query()->findOrFail($exception->approval['id'] ?? null);
}
