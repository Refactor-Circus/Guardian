<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\Approval\Actions\ApproveApprovalAction;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalAnswer;
use RefactorCircus\Guardian\Domains\Approval\Data\ApproveApprovalData;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalEventType;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalFailedException;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalRequiredException;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalEventModel;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalPolicyModel;
use RefactorCircus\Guardian\Domains\SecurityEvent\Models\SecurityEventModel;
use RefactorCircus\Guardian\Facades\Approvals;

require_once __DIR__.'/helpers.php';

// Criteria 2 to 7, 16, 22, 25 and 27: the gate asks, checks, and runs once.

beforeEach(function (): void {
    $this->channel = fakeOneTimeCodeChannel();
    $this->holder = user(['email' => 'ada@example.com', 'email_verified_at' => now()]);
    definePayoutChange();
});

it('asks for approval instead of running, by a code that states the action', function (): void {
    $answer = payoutChange($this->holder, ran: $ran);

    expect($answer)->toBeInstanceOf(ApprovalRequiredException::class)
        ->and($answer->status())->toBe(403)
        ->and($answer->approval)->toMatchArray(['action' => 'payouts.account.change', 'status' => 'pending', 'method' => 'email', 'destination' => 'a***@example.com', 'title' => 'Change payout account'])
        ->and($answer->approval['summary'])->toBe(['Account' => '••••5555', 'Amount' => '250.00'])
        ->and($ran)->toBe(0)
        ->and($this->channel->sent)->toHaveCount(1)
        ->and($this->channel->lastMessage()?->lines)->toBe(['Account' => '••••5555', 'Amount' => '250.00']);
});

it('runs the action once the holder answers with the code, then never again', function (): void {
    $asked = payoutChange($this->holder);
    $id = $asked->approval['id'];

    expect(payoutChange($this->holder, ['approval_id' => $id, 'approval_code' => $this->channel->lastCode()], ran: $ran))->toBe('changed')
        ->and($ran)->toBe(1)
        ->and(ApprovalModel::query()->find($id)->status)->toBe(ApprovalStatus::Consumed);

    $replay = payoutChange($this->holder, ['approval_id' => $id, 'approval_code' => $this->channel->lastCode()], ran: $again);

    expect($replay)->toBeInstanceOf(ApprovalFailedException::class)
        ->and($replay->problem)->toBe('approval_invalid')
        ->and($again)->toBe(0);
});

it('reuses the approval already waiting for the same action rather than send another code', function (): void {
    $first = payoutChange($this->holder);
    $second = payoutChange($this->holder);

    expect($second->approval['id'])->toBe($first->approval['id'])
        ->and($this->channel->sent)->toHaveCount(1);
});

it('asks afresh, and cancels the old approval, when the action changed', function (): void {
    $asked = payoutChange($this->holder);
    $code = $this->channel->lastCode();

    $changed = payoutChange($this->holder, ['approval_id' => $asked->approval['id'], 'approval_code' => $code], ['account' => 'GB33BUKB20201599999999', 'amount' => '250.00'], ran: $ran);

    expect($changed)->toBeInstanceOf(ApprovalFailedException::class)
        ->and($changed->status())->toBe(422)
        ->and($ran)->toBe(0)
        ->and(approvalOf($asked)->status)->toBe(ApprovalStatus::Cancelled)
        ->and(approvalOf($asked)->end_reason)->toBe('parameters_changed');
});

it('refuses a wrong code, counting it, and denies the approval at the last allowed one', function (): void {
    $asked = payoutChange($this->holder);
    $id = $asked->approval['id'];

    foreach (range(1, 4) as $attempt) {
        expect(payoutChange($this->holder, ['approval_id' => $id, 'approval_code' => '000000'])->getMessage())->toContain('not right');
    }

    $last = payoutChange($this->holder, ['approval_id' => $id, 'approval_code' => '000000']);

    expect($last->getMessage())->toContain('denied')
        ->and(approvalOf($asked)->status)->toBe(ApprovalStatus::Denied)
        ->and(approvalOf($asked)->attempts)->toBe(5)
        ->and(payoutChange($this->holder, ['approval_id' => $id, 'approval_code' => $this->channel->lastCode()], ran: $ran))->toBeInstanceOf(ApprovalFailedException::class)
        ->and($ran)->toBe(0);
});

it('answers 410 for an approval whose time ran out, and marks it expired', function (): void {
    $asked = payoutChange($this->holder);
    $code = $this->channel->lastCode();

    $this->travel(11)->minutes();

    $late = payoutChange($this->holder, ['approval_id' => $asked->approval['id'], 'approval_code' => $code]);

    expect($late->problem)->toBe('approval_expired')
        ->and($late->status())->toBe(410)
        ->and(approvalOf($asked)->status)->toBe(ApprovalStatus::Expired);
});

it('uses an approval approved elsewhere once, by its id alone', function (): void {
    $asked = payoutChange($this->holder);
    $approval = approvalOf($asked);
    app(ApproveApprovalAction::class)->execute($this->holder, $approval, new ApproveApprovalData(code: $this->channel->lastCode()));

    expect(payoutChange($this->holder, ['approval_id' => $asked->approval['id']], ran: $ran))->toBe('changed')
        ->and($ran)->toBe(1);
});

it('leaves the approval used when the work fails, recording the failure, and never runs it again', function (): void {
    $asked = payoutChange($this->holder);
    $code = $this->channel->lastCode();

    expect(fn () => Approvals::run('payouts.account.change', $this->holder, ['account' => 'GB33BUKB20201555555555', 'amount' => '250.00'], fn () => throw new RuntimeException('bank down'), ApprovalAnswer::fromArray(['approval_id' => $asked->approval['id'], 'approval_code' => $code])))
        ->toThrow(RuntimeException::class, 'bank down');

    expect(approvalOf($asked))->status->toBe(ApprovalStatus::Consumed)->end_reason->toBe('work_failed')
        ->and(payoutChange($this->holder, ['approval_id' => $asked->approval['id']], ran: $ran))->toBeInstanceOf(ApprovalFailedException::class)
        ->and($ran)->toBe(0);
});

it('refuses another holder\'s approval id', function (): void {
    $asked = payoutChange($this->holder);

    $other = payoutChange(user(), ['approval_id' => $asked->approval['id'], 'approval_code' => $this->channel->lastCode()], ran: $ran);

    expect($other->problem)->toBe('approval_invalid')->and($ran)->toBe(0);
});

it('runs ungated, recording nothing, under the kill switch or an off requirement', function (callable $arrange): void {
    $arrange();

    expect(payoutChange($this->holder, ran: $ran))->toBe('changed')
        ->and($ran)->toBe(1)
        ->and(ApprovalModel::query()->count())->toBe(0);
})->with([
    'kill switch' => [fn () => config()->set('guardian.approvals.enabled', false)],
    'default mode' => [fn () => config()->set('guardian.approvals.default_mode', 'off')],
    'policy' => [fn () => ApprovalPolicyModel::query()->create(['action' => 'payouts.account.change', 'mode' => 'off'])],
]);

it('keeps the gate on for any value of the kill switch but false', function (): void {
    config()->set('guardian.approvals.enabled', 'no');

    expect(payoutChange($this->holder))->toBeInstanceOf(ApprovalRequiredException::class);
});

it('keeps the most restrictive matching policy', function (): void {
    ApprovalPolicyModel::query()->create(['action' => '*', 'mode' => 'off']);
    ApprovalPolicyModel::query()->create(['action' => 'payouts.account.change', 'mode' => 'required']);

    expect(payoutChange($this->holder))->toBeInstanceOf(ApprovalRequiredException::class);
});

it('fails closed with 503 when the code cannot be sent', function (): void {
    $this->channel->fail = true;

    $answer = payoutChange($this->holder, ran: $ran);

    expect($answer->problem)->toBe('approval_unavailable')
        ->and($answer->status())->toBe(503)
        ->and($ran)->toBe(0)
        ->and(ApprovalModel::query()->sole()->status)->toBe(ApprovalStatus::Cancelled)
        ->and(ApprovalEventModel::query()->pluck('type')->all())->toContain(ApprovalEventType::DeliveryFailed);
});

it('answers 503 when the holder has no way to approve', function (): void {
    $answer = payoutChange(user(['email_verified_at' => null]), ran: $ran);

    expect($answer->problem)->toBe('approval_unavailable')->and($ran)->toBe(0);
});

it('keeps a trail and logs approvals and failures, never the code', function (): void {
    $asked = payoutChange($this->holder);
    $code = $this->channel->lastCode();
    payoutChange($this->holder, ['approval_id' => $asked->approval['id'], 'approval_code' => '000000']);
    payoutChange($this->holder, ['approval_id' => $asked->approval['id'], 'approval_code' => $code]);

    expect(ApprovalEventModel::query()->orderBy('id')->pluck('type')->map->value->all())
        ->toBe(['requested', 'challenge_sent', 'wrong_code', 'approved', 'consumed', 'completed'])
        ->and(SecurityEventModel::query()->pluck('type')->map(fn ($type) => $type->value)->all())->toContain('approval.failed', 'approval.approved')
        ->and(json_encode([ApprovalEventModel::query()->get(), SecurityEventModel::query()->get(), DB::table('guardian_approvals')->get()]))->not->toContain($code);
});

it('renders an RFC 9457 problem document', function (): void {
    $response = payoutChange($this->holder)->render();
    $body = json_decode((string) $response->getContent(), true);

    expect($response->getStatusCode())->toBe(403)
        ->and($response->headers->get('Content-Type'))->toBe('application/problem+json')
        ->and($body)->toMatchArray(['type' => 'urn:guardian:problem:approval_required', 'title' => 'Approval required', 'status' => 403, 'code' => 'approval_required'])
        ->and($body['approval'])->toHaveKeys(['id', 'action', 'status', 'method', 'methods', 'destination', 'expires_at', 'title', 'summary'])
        ->and($body['approval'])->not->toHaveKey('binding');
});
