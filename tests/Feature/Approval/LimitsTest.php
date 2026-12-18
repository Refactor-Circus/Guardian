<?php

declare(strict_types=1);

use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalFailedException;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalRequiredException;

require_once __DIR__.'/helpers.php';

// Criteria 15 and 17: resends and the abuse caps.

beforeEach(function (): void {
    $this->channel = fakeOneTimeCodeChannel();
    $this->holder = user(['email' => 'ada@example.com', 'email_verified_at' => now()]);
    definePayoutChange();
});

it('resends the code after the interval, up to the limit', function (): void {
    $asked = payoutChange($this->holder);
    $id = $asked->approval['id'];

    $tooSoon = payoutChange($this->holder, ['approval_id' => $id, 'resend' => true]);

    expect($tooSoon->problem)->toBe('approval_rate_limited')
        ->and($tooSoon->retryAfter)->toBeGreaterThan(0)
        ->and($tooSoon->render()->headers->get('Retry-After'))->toBe((string) $tooSoon->retryAfter);

    foreach ([2, 3] as $send) {
        $this->travel(61)->seconds();
        expect(payoutChange($this->holder, ['approval_id' => $id, 'resend' => true]))->toBeInstanceOf(ApprovalRequiredException::class)
            ->and($this->channel->sent)->toHaveCount($send);
    }

    $this->travel(61)->seconds();

    expect(payoutChange($this->holder, ['approval_id' => $id, 'resend' => true])->getMessage())->toContain('as many times as allowed');
});

it('accepts only the latest code after a resend', function (): void {
    $asked = payoutChange($this->holder);
    $first = $this->channel->lastCode();
    $this->travel(61)->seconds();
    payoutChange($this->holder, ['approval_id' => $asked->approval['id'], 'resend' => true]);

    if ($first !== $this->channel->lastCode()) {
        expect(payoutChange($this->holder, ['approval_id' => $asked->approval['id'], 'approval_code' => $first]))->toBeInstanceOf(ApprovalFailedException::class);
    }

    expect(payoutChange($this->holder, ['approval_id' => $asked->approval['id'], 'approval_code' => $this->channel->lastCode()]))->toBe('changed');
});

it('caps the codes sent to one holder an hour', function (): void {
    config()->set('guardian.approvals.caps.per_user_hourly', 2);

    payoutChange($this->holder, parameters: ['account' => '1', 'amount' => '1']);
    payoutChange($this->holder, parameters: ['account' => '2', 'amount' => '1']);
    $third = payoutChange($this->holder, parameters: ['account' => '3', 'amount' => '1']);

    expect($third->problem)->toBe('approval_rate_limited')
        ->and($third->status())->toBe(429)
        ->and($this->channel->sent)->toHaveCount(2);
});

it('caps the codes sent to one destination an hour, across holders', function (): void {
    config()->set('guardian.approvals.caps.per_destination_hourly', 1);
    $twin = user(['email' => 'ADA@example.com', 'email_verified_at' => now()]);

    payoutChange($this->holder);

    expect(payoutChange($twin)->problem)->toBe('approval_rate_limited');
});

it('caps wrong answers per holder an hour, across approvals', function (): void {
    config()->set('guardian.approvals.caps.failed_attempts_hourly', 2);

    $first = payoutChange($this->holder, parameters: ['account' => '1', 'amount' => '1']);
    payoutChange($this->holder, ['approval_id' => $first->approval['id'], 'approval_code' => '000000'], ['account' => '1', 'amount' => '1']);
    payoutChange($this->holder, ['approval_id' => $first->approval['id'], 'approval_code' => '000000'], ['account' => '1', 'amount' => '1']);

    $second = payoutChange($this->holder, parameters: ['account' => '2', 'amount' => '1']);

    expect(payoutChange($this->holder, ['approval_id' => $second->approval['id'], 'approval_code' => $this->channel->lastCode()], ['account' => '2', 'amount' => '1'])->problem)
        ->toBe('approval_rate_limited');
});

it('falls back from SMS to email past the daily text ceiling', function (): void {
    config()->set('guardian.approvals.caps.sms_daily', 1);
    enrolOneTimeCode($this->holder, $this->channel, 'sms');
    config()->set('guardian.approvals.methods.order', ['sms', 'email']);

    payoutChange($this->holder, parameters: ['account' => '1', 'amount' => '1']);
    $second = payoutChange($this->holder, parameters: ['account' => '2', 'amount' => '1']);

    expect($second->approval['method'])->toBe('email');
});

it('switches a cap off when it is null', function (): void {
    config()->set('guardian.approvals.caps.per_user_hourly', null);
    config()->set('guardian.approvals.caps.per_destination_hourly', null);

    foreach (range(1, 12) as $account) {
        expect(payoutChange($this->holder, parameters: ['account' => (string) $account, 'amount' => '1']))->toBeInstanceOf(ApprovalRequiredException::class);
    }
});
