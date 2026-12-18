<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use RefactorCircus\Guardian\Domains\Approval\Events\DestinationRemovedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\DestinationVerifiedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Models\VerifiedDestinationModel;
use RefactorCircus\Guardian\Domains\TwoFactor\Models\TwoFactorMethodModel;

require_once __DIR__.'/helpers.php';

// Criterion 29 (D-010): destinations proved without enabling two-factor.

beforeEach(function (): void {
    $this->channel = fakeOneTimeCodeChannel();
    $this->user = signedIn(user(['email_verified_at' => null]));
});

it('proves an email address with a code, then sends approval codes there', function (): void {
    Event::fake([DestinationVerifiedActionEvent::class]);

    $id = $this->postJson(route('guardian.me.destinations.store'), ['type' => 'email', 'destination' => 'finance@example.com'])
        ->assertAccepted()->assertJsonPath('data.verified', false)->assertJsonPath('data.destination', 'f***@example.com')
        ->json('data.id');

    $this->postJson(route('guardian.me.destinations.verify', $id), ['code' => $this->channel->lastCode()])
        ->assertOk()->assertJsonPath('data.verified', true);

    Event::assertDispatched(DestinationVerifiedActionEvent::class);

    expect(TwoFactorMethodModel::query()->count())->toBe(0);

    definePayoutChange();
    payoutChange($this->user);

    expect($this->channel->sent[1]['destination'])->toBe('finance@example.com');
});

it('refuses a wrong code and gives up after five', function (): void {
    $id = $this->postJson(route('guardian.me.destinations.store'), ['type' => 'email', 'destination' => 'finance@example.com'])->json('data.id');

    foreach (range(1, 5) as $attempt) {
        $this->postJson(route('guardian.me.destinations.verify', $id), ['code' => '000000'])->assertJsonValidationErrors('code');
    }

    $this->postJson(route('guardian.me.destinations.verify', $id), ['code' => $this->channel->lastCode()])
        ->assertUnprocessable()->assertJsonPath('errors.code.0', 'No code is waiting for this destination. Ask for a new one.');
});

it('refuses a malformed destination and one already verified', function (): void {
    $this->postJson(route('guardian.me.destinations.store'), ['type' => 'sms', 'destination' => '07700900123'])->assertJsonValidationErrors('destination');
    $this->postJson(route('guardian.me.destinations.store'), ['type' => 'email', 'destination' => 'not an email'])->assertJsonValidationErrors('destination');

    $id = $this->postJson(route('guardian.me.destinations.store'), ['type' => 'email', 'destination' => 'finance@example.com'])->json('data.id');
    $this->postJson(route('guardian.me.destinations.verify', $id), ['code' => $this->channel->lastCode()])->assertOk();

    $this->postJson(route('guardian.me.destinations.store'), ['type' => 'email', 'destination' => 'FINANCE@example.com'])->assertJsonValidationErrors('destination');
});

it('lists and removes the caller\'s own destinations only', function (): void {
    Event::fake([DestinationRemovedActionEvent::class]);
    $id = $this->postJson(route('guardian.me.destinations.store'), ['type' => 'sms', 'destination' => '+447700900123'])->json('data.id');

    $this->getJson(route('guardian.me.destinations.index'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.type', 'sms');

    signedIn(user());
    $this->deleteJson(route('guardian.me.destinations.destroy', $id))->assertNotFound();

    signedIn($this->user);
    $this->deleteJson(route('guardian.me.destinations.destroy', $id))->assertNoContent();

    Event::assertDispatched(DestinationRemovedActionEvent::class);
    expect(VerifiedDestinationModel::query()->count())->toBe(0);
});
