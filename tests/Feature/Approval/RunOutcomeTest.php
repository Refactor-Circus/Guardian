<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use RefactorCircus\Guardian\Domains\Approval\Actions\ApproveApprovalAction;
use RefactorCircus\Guardian\Domains\Approval\Actions\ConsumeApprovalAction;
use RefactorCircus\Guardian\Domains\Approval\Actions\RecordApprovalOutcomeAction;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalAnswer;
use RefactorCircus\Guardian\Domains\Approval\Data\ApproveApprovalData;
use RefactorCircus\Guardian\Domains\Approval\Data\ConsumeApprovalData;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalException;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalFailedException;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalEventModel;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Facades\Approvals;

require_once __DIR__.'/helpers.php';
require_once __DIR__.'/../Permission/helpers.php';

// Criteria 1 to 9 of 2026-12-18-1804: an approval is used and committed
// before the work runs, the work runs outside any transaction of
// Guardian's, and its outcome is recorded after; nothing is ever replayed.

const PAYOUT = ['account' => 'GB33BUKB20201555555555', 'amount' => '250.00'];

beforeEach(function (): void {
    $this->channel = fakeOneTimeCodeChannel();
    $this->holder = user(['email' => 'ada@example.com', 'email_verified_at' => now()]);
    definePayoutChange();
});

/**
 * Ask for the payout change and approve it with the code, so the next run
 * by id alone uses it.
 */
function approvedPayout(mixed $holder, mixed $channel): ApprovalModel
{
    $approval = approvalOf(payoutChange($holder));
    app(ApproveApprovalAction::class)->execute($holder, $approval, new ApproveApprovalData(code: $channel->lastCode()));

    return $approval->refresh();
}

/**
 * Run the payout change with `$work` under the given approval.
 */
function runPayout(mixed $holder, ApprovalModel $approval, Closure $work): mixed
{
    return Approvals::run('payouts.account.change', $holder, PAYOUT, $work, ApprovalAnswer::fromArray(['approval_id' => $approval->id]));
}

/**
 * The approval's trail entry types, oldest first.
 *
 * @return list<string>
 */
function trailOf(ApprovalModel $approval): array
{
    return ApprovalEventModel::query()->where('approval_id', $approval->id)->orderBy('id')->pluck('type')->map->value->all();
}

it('uses the approval, and commits that, before the work runs, outside any transaction of Guardian\'s', function (): void {
    $approval = approvedPayout($this->holder, $this->channel);
    $level = DB::transactionLevel();
    $seen = [];

    $result = runPayout($this->holder, $approval, function () use ($approval, &$seen): string {
        $seen = [
            'level' => DB::transactionLevel(),
            'status' => ApprovalModel::query()->find($approval->id)?->status,
            'trail' => trailOf($approval),
        ];

        return 'changed';
    });

    expect($result)->toBe('changed')
        ->and($seen['level'])->toBe($level)
        ->and($seen['status'])->toBe(ApprovalStatus::Consumed)
        ->and($seen['trail'])->toContain('consumed')->not->toContain('completed');
});

it('records the outcome after the work completes, in its own transaction', function (): void {
    $approval = approvedPayout($this->holder, $this->channel);

    expect(runPayout($this->holder, $approval, fn (): string => 'changed'))->toBe('changed')
        ->and($approval->refresh())->status->toBe(ApprovalStatus::Consumed)->end_reason->toBe('completed')
        ->and(array_slice(trailOf($approval), -2))->toBe(['consumed', 'completed']);
});

it('keeps a payment provider\'s call that succeeded before a database failure, and never makes it again', function (): void {
    Http::fake(['psp.test/*' => Http::response(['status' => 'captured'])]);
    $approval = approvedPayout($this->holder, $this->channel);

    $charge = function (): never {
        Http::post('https://psp.test/charges', ['amount' => '250.00']);
        DB::table('host_ledger_that_does_not_exist')->insert(['amount' => '250.00']);

        throw new LogicException('unreachable');
    };

    expect(fn () => runPayout($this->holder, $approval, $charge))->toThrow(QueryException::class);

    Http::assertSentCount(1);

    $failed = ApprovalEventModel::query()->where('approval_id', $approval->id)->where('type', 'work_failed')->sole();

    expect($approval->refresh())->status->toBe(ApprovalStatus::Consumed)->end_reason->toBe('work_failed')
        ->and($failed->context)->toBe(['error' => QueryException::class]);

    $replay = null;

    try {
        runPayout($this->holder, $approval, $charge);
    } catch (ApprovalException $exception) {
        $replay = $exception;
    }

    expect($replay)->toBeInstanceOf(ApprovalFailedException::class)
        ->and($replay?->problem)->toBe('approval_invalid');

    Http::assertSentCount(1);
});

it('refuses a second caller using the same approval while the first one\'s work runs', function (): void {
    $approval = approvedPayout($this->holder, $this->channel);
    $inner = null;

    runPayout($this->holder, $approval, function () use ($approval, &$inner): string {
        $inner = payoutChange($this->holder, ['approval_id' => $approval->id], ran: $ran);
        $inner = [$inner, $ran];

        return 'changed';
    });

    expect($inner[0])->toBeInstanceOf(ApprovalFailedException::class)
        ->and($inner[0]->problem)->toBe('approval_invalid')
        ->and($inner[1])->toBe(0);
});

it('lets only one of two racing consumes use the approval', function (): void {
    $approval = approvedPayout($this->holder, $this->channel);
    $stale = ApprovalModel::query()->findOrFail($approval->id);
    $binding = (string) DB::table('guardian_approvals')->where('id', $approval->id)->value('binding');

    app(ConsumeApprovalAction::class)->execute($approval, new ConsumeApprovalData($binding));

    expect(fn () => app(ConsumeApprovalAction::class)->execute($stale, new ConsumeApprovalData($binding)))
        ->toThrow(ApprovalFailedException::class);

    expect(trailOf($approval))->toContain('consumed')
        ->and(array_count_values(trailOf($approval))['consumed'])->toBe(1);
});

it('leaves the host\'s own transaction to the host: its writes roll back, the approval stays used', function (): void {
    $approval = approvedPayout($this->holder, $this->channel);
    $users = DB::table('users')->count();

    expect(fn () => runPayout($this->holder, $approval, fn () => DB::transaction(function (): never {
        DB::table('users')->insert(['name' => 'Ledger', 'email' => 'ledger@example.com', 'password' => 'x']);

        throw new RuntimeException('ledger refused');
    })))->toThrow(RuntimeException::class, 'ledger refused');

    expect(DB::table('users')->count())->toBe($users)
        ->and($approval->refresh())->status->toBe(ApprovalStatus::Consumed)->end_reason->toBe('work_failed');
});

it('records a bypass before the work and its outcome after, the same way', function (): void {
    $staff = user();
    assignDirectly($staff, roleGranting('approval-bypass', ['guardian.approvals.bypass']));
    $seen = null;

    Approvals::run('payouts.account.change', $this->holder, PAYOUT, function () use (&$seen): string {
        $seen = [ApprovalModel::query()->sole()->status, DB::transactionLevel()];

        return 'changed';
    }, actor: $staff);

    $approval = ApprovalModel::query()->sole();

    expect($seen)->toBe([ApprovalStatus::Bypassed, DB::transactionLevel()])
        ->and($approval->end_reason)->toBe('completed')
        ->and(trailOf($approval))->toBe(['bypassed', 'completed']);
});

it('reports a failure to record the outcome, and still answers the work\'s result', function (): void {
    Exceptions::fake();
    $approval = approvedPayout($this->holder, $this->channel);

    app()->bind(RecordApprovalOutcomeAction::class, fn () => throw new RuntimeException('trail down'));

    expect(runPayout($this->holder, $approval, fn (): string => 'changed'))->toBe('changed')
        ->and($approval->refresh()->status)->toBe(ApprovalStatus::Consumed);

    Exceptions::assertReported(fn (RuntimeException $exception): bool => $exception->getMessage() === 'trail down');
});
