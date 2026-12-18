<?php

declare(strict_types=1);

use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalRequiredException;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalPolicyModel;

require_once __DIR__.'/helpers.php';

// Criteria 8 and 9: approval policies, by role and scope.

beforeEach(function (): void {
    fakeOneTimeCodeChannel();
    definePayoutChange();
    signedIn();
});

it('creates, lists and deletes approval policies', function (): void {
    $id = $this->postJson(route('guardian.approval-policies.store'), ['action' => 'payouts.account.change', 'mode' => 'optional_opt_out', 'min_method' => 'totp'])
        ->assertCreated()
        ->assertJsonPath('data.mode', 'optional_opt_out')
        ->assertJsonPath('data.min_method', 'totp')
        ->json('data.id');

    ApprovalPolicyModel::query()->create(['action' => 'api-tokens.create', 'mode' => 'required']);

    $this->getJson(route('guardian.approval-policies.index', ['action' => 'payouts.account.change']))->assertOk()->assertJsonCount(1, 'data');

    $this->deleteJson(route('guardian.approval-policies.destroy', $id))->assertNoContent();

    expect(ApprovalPolicyModel::query()->count())->toBe(1);
});

it('refuses an unknown mode, action key or method, field by field', function (array $body, string $field): void {
    $this->postJson(route('guardian.approval-policies.store'), $body)->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    [['mode' => 'sometimes'], 'mode'],
    [['mode' => 'required', 'action' => 'Not A Key'], 'action'],
    [['mode' => 'required', 'min_method' => 'carrier-pigeon'], 'min_method'],
]);

it('covers a role\'s holders only', function (): void {
    require_once __DIR__.'/../Permission/helpers.php';
    $role = roleGranting('treasurer', []);
    ApprovalPolicyModel::query()->create(['action' => '*', 'mode' => 'off']);
    ApprovalPolicyModel::query()->create(['action' => '*', 'mode' => 'required', 'role' => 'treasurer']);
    $treasurer = user(['email_verified_at' => now()]);
    assignDirectly($treasurer, $role);

    expect(payoutChange($treasurer))->toBeInstanceOf(ApprovalRequiredException::class)
        ->and(payoutChange(user(['email_verified_at' => now()])))->toBe('changed');
});
