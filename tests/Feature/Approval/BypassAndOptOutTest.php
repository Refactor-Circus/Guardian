<?php

declare(strict_types=1);

use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalNotice;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalRequiredException;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalConsentModel;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalPolicyModel;
use RefactorCircus\Guardian\Domains\SecurityEvent\Models\SecurityEventModel;
use Workbench\App\Models\User;

require_once __DIR__.'/helpers.php';
require_once __DIR__.'/../Permission/helpers.php';

// Criteria 19 to 21: staff bypass and the holder's opt-out, always recorded.

beforeEach(function (): void {
    $this->channel = fakeOneTimeCodeChannel();
    $this->holder = user(['email' => 'ada@example.com', 'email_verified_at' => now()]);
});

function staffWithBypass(): User
{
    $staff = user();
    assignDirectly($staff, roleGranting('approval-bypass', ['guardian.approvals.bypass']));

    return $staff;
}

it('lets staff with the bypass ability act for someone else, recorded as bypassed', function (): void {
    definePayoutChange();
    $staff = staffWithBypass();

    expect(payoutChange($this->holder, actor: $staff, ran: $ran))->toBe('changed')
        ->and($ran)->toBe(1)
        ->and(ApprovalModel::query()->sole())->status->toBe(ApprovalStatus::Bypassed)->actor_id->toBe((string) $staff->getKey())
        ->and(SecurityEventModel::query()->pluck('type')->map->value->all())->toContain('approval.bypassed')
        ->and($this->channel->sent)->toBe([]);
});

it('gates staff without the ability, or on a definition that forbids bypass, asking the holder', function (bool $grant, bool $allows): void {
    definePayoutChange(bypass: $allows);
    $staff = $grant ? staffWithBypass() : user();

    $answer = payoutChange($this->holder, actor: $staff, ran: $ran);

    expect($answer)->toBeInstanceOf(ApprovalRequiredException::class)
        ->and($answer->getMessage())->toContain('account holder')
        ->and($ran)->toBe(0);
})->with([
    'no ability' => [false, true],
    'definition forbids' => [true, false],
]);

it('never lets a holder bypass their own approval', function (): void {
    definePayoutChange();
    $staff = staffWithBypass();

    expect(payoutChange($staff, actor: $staff))->toBeInstanceOf(ApprovalRequiredException::class);
});

it('skips approval for a holder who opted out under an optional policy, with opt-outs on', function (): void {
    definePayoutChange(notice: new ApprovalNotice('2', 'You will not be asked to approve payout changes.'));
    config()->set('guardian.approvals.opt_outs.enabled', true);
    ApprovalPolicyModel::query()->create(['action' => 'payouts.account.change', 'mode' => 'optional_opt_out']);
    $consent = ApprovalConsentModel::query()->create(['user_id' => (string) $this->holder->getKey(), 'action' => 'payouts.account.change', 'notice_version' => '2', 'source' => 'http', 'accepted_at' => now()]);

    expect(payoutChange($this->holder, ran: $ran))->toBe('changed')
        ->and($ran)->toBe(1)
        ->and(ApprovalModel::query()->sole())->status->toBe(ApprovalStatus::Skipped)->consent_id->toBe($consent->id)
        ->and(SecurityEventModel::query()->pluck('type')->map->value->all())->toContain('approval.skipped');
});

it('ignores an opt-out unless every condition holds', function (callable $arrange): void {
    definePayoutChange(notice: new ApprovalNotice('2', 'Notice'));
    config()->set('guardian.approvals.opt_outs.enabled', true);
    ApprovalPolicyModel::query()->create(['action' => 'payouts.account.change', 'mode' => 'optional_opt_out']);
    ApprovalConsentModel::query()->create(['user_id' => (string) $this->holder->getKey(), 'action' => 'payouts.account.change', 'notice_version' => '2', 'source' => 'http', 'accepted_at' => now()]);

    $arrange($this->holder);

    expect(payoutChange($this->holder))->toBeInstanceOf(ApprovalRequiredException::class);
})->with([
    'opt-outs off' => [fn () => config()->set('guardian.approvals.opt_outs.enabled', false)],
    'opt-outs truthy string' => [fn () => config()->set('guardian.approvals.opt_outs.enabled', '1')],
    'required policy' => [fn () => ApprovalPolicyModel::query()->update(['mode' => 'required'])],
    'notice changed' => [fn () => ApprovalConsentModel::query()->update(['notice_version' => '1'])],
    'revoked' => [fn () => ApprovalConsentModel::query()->update(['revoked_at' => now()])],
]);
