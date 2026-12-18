<?php

declare(strict_types=1);

use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;

require_once __DIR__.'/helpers.php';

// Criteria 23 and 25: approvals over the JSON API.

beforeEach(function (): void {
    $this->channel = fakeOneTimeCodeChannel();
    $this->holder = user(['email' => 'ada@example.com', 'email_verified_at' => now()]);
    definePayoutChange();
    $this->asked = payoutChange($this->holder);
});

it('lists every approval for staff, filtered, and shows one with its trail', function (): void {
    payoutChange(user(['email' => 'bob@example.com', 'email_verified_at' => now()]));
    signedIn();

    $this->getJson(route('guardian.approvals.index'))->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('guardian.approvals.index', ['holder' => (string) $this->holder->getKey()]))->assertOk()->assertJsonCount(1, 'data');

    $this->getJson(route('guardian.approvals.show', $this->asked->approval['id']))
        ->assertOk()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.destination', 'a***@example.com')
        ->assertJsonPath('data.events.0.type', 'requested')
        ->assertJsonMissingPath('data.binding');
});

it('lists the holder\'s own approvals only', function (): void {
    payoutChange(user(['email' => 'bob@example.com', 'email_verified_at' => now()]));
    signedIn($this->holder);

    $this->getJson(route('guardian.me.approvals.index', ['status' => 'pending']))->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $this->asked->approval['id']);
});

it('lets the holder approve out of band, then the action runs by id alone', function (): void {
    signedIn($this->holder);

    $this->postJson(route('guardian.approvals.approve', $this->asked->approval['id']), ['code' => $this->channel->lastCode()])
        ->assertOk()->assertJsonPath('data.status', 'approved');

    expect(payoutChange($this->holder, ['approval_id' => $this->asked->approval['id']]))->toBe('changed');
});

it('answers a wrong code with an RFC 9457 problem', function (): void {
    signedIn($this->holder);

    $this->postJson(route('guardian.approvals.approve', $this->asked->approval['id']), ['code' => '000000'])
        ->assertStatus(422)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'urn:guardian:problem:approval_invalid')
        ->assertJsonPath('code', 'approval_invalid');
});

it('lets the holder deny, and the action never runs with it', function (): void {
    signedIn($this->holder);

    $this->postJson(route('guardian.approvals.deny', $this->asked->approval['id']))->assertOk()->assertJsonPath('data.status', 'denied');

    expect(payoutChange($this->holder, ['approval_id' => $this->asked->approval['id']], ran: $ran))->problem->toBe('approval_invalid')
        ->and($ran)->toBe(0);
});

it('resends the code after the interval', function (): void {
    signedIn($this->holder);
    $this->travel(61)->seconds();

    $this->postJson(route('guardian.approvals.challenge', $this->asked->approval['id']))
        ->assertOk()->assertJsonPath('data.approval.method', 'email')->assertJsonPath('data.methods', ['email']);

    expect($this->channel->sent)->toHaveCount(2);
});

it('lets the holder or whoever asked cancel, nobody else', function (): void {
    signedIn(user());
    $this->postJson(route('guardian.approvals.cancel', $this->asked->approval['id']))->assertNotFound();

    signedIn($this->holder);
    $this->postJson(route('guardian.approvals.cancel', $this->asked->approval['id']))->assertOk()->assertJsonPath('data.status', 'cancelled');
});

it('hides another holder\'s approval from approve, deny and challenge', function (string $route, array $body): void {
    signedIn(user());

    $this->postJson(route($route, $this->asked->approval['id']), $body)->assertNotFound();

    expect(ApprovalModel::query()->sole()->status)->toBe(ApprovalStatus::Pending);
})->with([
    ['guardian.approvals.approve', ['code' => '123456']],
    ['guardian.approvals.deny', []],
    ['guardian.approvals.challenge', []],
]);
