<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalEventType;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalTrailException;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalEventModel;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Exceptions\RollbackRefusedException;

// Criteria 22 and 28: the approval tables, the append-only trail, pruning.

function approvalRow(array $attributes = []): ApprovalModel
{
    return ApprovalModel::query()->create($attributes + [
        'action' => 'payouts.account.change',
        'holder_id' => '1',
        'status' => ApprovalStatus::Pending,
        'binding' => str_repeat('a', 64),
        'title' => 'Change payout account',
        'summary' => ['Account' => '••••5555'],
        'expires_at' => now()->addMinutes(10),
        'max_attempts' => 5,
    ]);
}

function approvalMigration(): object
{
    return require dirname(__DIR__, 3).'/database/migrations/2026_12_18_000001_create_guardian_approval_tables.php';
}

it('creates the six approval tables', function (string $table): void {
    expect(Schema::hasTable($table))->toBeTrue();
})->with(['guardian_approvals', 'guardian_approval_events', 'guardian_approval_codes', 'guardian_approval_policies', 'guardian_approval_consents', 'guardian_verified_destinations']);

it('refuses to roll back over approvals unless forced', function (): void {
    approvalRow();

    expect(fn () => approvalMigration()->down())->toThrow(RollbackRefusedException::class, 'guardian_approvals');

    config()->set('guardian.migrations.force_rollback', true);
    approvalMigration()->down();

    expect(Schema::hasTable('guardian_approvals'))->toBeFalse();
});

it('never changes a trail entry once written', function (): void {
    $event = ApprovalEventModel::query()->create(['approval_id' => approvalRow()->id, 'type' => ApprovalEventType::Requested]);

    expect(fn () => $event->forceFill(['type' => ApprovalEventType::Approved])->save())->toThrow(ApprovalTrailException::class);
});

it('prunes ended approvals and their trail past the retention, keeping live and recent ones', function (): void {
    $old = approvalRow(['status' => ApprovalStatus::Consumed]);
    $old->forceFill(['created_at' => now()->subDays(400)])->save();
    ApprovalEventModel::query()->create(['approval_id' => $old->id, 'type' => ApprovalEventType::Consumed]);
    $pending = approvalRow();
    $pending->forceFill(['created_at' => now()->subDays(400)])->save();
    $recent = approvalRow(['status' => ApprovalStatus::Denied]);

    $this->artisan('model:prune', ['--model' => [ApprovalModel::class]])->assertSuccessful();

    expect(ApprovalModel::query()->pluck('id')->all())->toEqualCanonicalizing([$pending->id, $recent->id])
        ->and(ApprovalEventModel::query()->count())->toBe(0);
});

it('keeps every approval when the retention is null', function (): void {
    config()->set('guardian.approvals.retention_days', null);
    approvalRow(['status' => ApprovalStatus::Consumed])->forceFill(['created_at' => now()->subDays(4000)])->save();

    $this->artisan('model:prune', ['--model' => [ApprovalModel::class]])->assertSuccessful();

    expect(ApprovalModel::query()->count())->toBe(1);
});
