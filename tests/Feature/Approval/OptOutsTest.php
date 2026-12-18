<?php

declare(strict_types=1);

use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalNotice;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalConsentModel;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalPolicyModel;
use RefactorCircus\Guardian\Domains\SecurityEvent\Models\SecurityEventModel;

require_once __DIR__.'/helpers.php';

// Criterion 20: a holder's own opt-outs, with the notice they accepted.

beforeEach(function (): void {
    fakeOneTimeCodeChannel();
    definePayoutChange(notice: new ApprovalNotice('2', 'You will not be asked to approve payout changes.'));
    config()->set('guardian.approvals.opt_outs.enabled', true);
    $this->holder = signedIn(user(['email_verified_at' => now()]));
});

it('records, lists and revokes an opt-out, logging each', function (): void {
    $this->postJson(route('guardian.me.approval-opt-outs.store'), ['action' => 'payouts.account.change', 'notice_version' => '2'])
        ->assertCreated()->assertJsonPath('data.notice_version', '2')->assertJsonPath('data.source', 'http');

    $this->getJson(route('guardian.me.approval-opt-outs.index'))->assertOk()->assertJsonCount(1, 'data');

    ApprovalPolicyModel::query()->create(['action' => 'payouts.account.change', 'mode' => 'optional_opt_out']);
    expect(payoutChange($this->holder))->toBe('changed');

    $this->deleteJson(route('guardian.me.approval-opt-outs.destroy', 'payouts.account.change'))->assertNoContent();

    expect(payoutChange($this->holder))->not->toBe('changed')
        ->and(SecurityEventModel::query()->pluck('type')->map->value->all())->toContain('approval.opt_out_recorded', 'approval.opt_out_revoked');
});

it('refuses an opt-out the definition does not offer, a stale notice, or with opt-outs off', function (callable $arrange, array $body, string $field): void {
    $arrange();

    $this->postJson(route('guardian.me.approval-opt-outs.store'), $body)->assertUnprocessable()->assertJsonValidationErrors($field);

    expect(ApprovalConsentModel::query()->count())->toBe(0);
})->with([
    'no notice' => [fn () => definePayoutChange(key: 'api-tokens.create'), ['action' => 'api-tokens.create', 'notice_version' => '2'], 'action'],
    'unknown action' => [fn () => null, ['action' => 'nope', 'notice_version' => '2'], 'action'],
    'stale notice' => [fn () => null, ['action' => 'payouts.account.change', 'notice_version' => '1'], 'notice_version'],
    'off' => [fn () => config()->set('guardian.approvals.opt_outs.enabled', false), ['action' => 'payouts.account.change', 'notice_version' => '2'], 'action'],
]);

it('replaces an earlier opt-out of the same action', function (): void {
    $this->postJson(route('guardian.me.approval-opt-outs.store'), ['action' => 'payouts.account.change', 'notice_version' => '2'])->assertCreated();
    $this->postJson(route('guardian.me.approval-opt-outs.store'), ['action' => 'payouts.account.change', 'notice_version' => '2'])->assertCreated();

    expect(ApprovalConsentModel::query()->whereNull('revoked_at')->count())->toBe(1)
        ->and(ApprovalConsentModel::query()->count())->toBe(2);
});

it('answers 422 revoking an opt-out the holder does not have', function (): void {
    $this->deleteJson(route('guardian.me.approval-opt-outs.destroy', 'payouts.account.change'))->assertUnprocessable()->assertJsonValidationErrors('action');
});
