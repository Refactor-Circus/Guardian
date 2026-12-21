<?php

declare(strict_types=1);

use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalCodePolicy;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalFailedException;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalRequiredException;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalPolicyModel;
use RefactorCircus\Guardian\Domains\Approval\Models\VerifiedDestinationModel;
use RefactorCircus\Guardian\Domains\Approval\Support\ApprovalBinding;
use RefactorCircus\Guardian\Domains\Approval\Support\DestinationHash;
use RefactorCircus\Guardian\Domains\TwoFactor\Passkeys\PasskeyCeremony;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\Mask;

require_once __DIR__.'/helpers.php';

// Criteria 10 to 14: which method approves, and how each proves it.

beforeEach(function (): void {
    $this->channel = fakeOneTimeCodeChannel();
    $this->holder = user(['email' => 'ada@example.com', 'email_verified_at' => now()]);
});

function base64UrlDecode(string $value): string
{
    return (string) base64_decode(strtr($value, '-_', '+/'), true);
}

it('prefers a passkey, signing over the transaction itself', function (): void {
    definePayoutChange();
    $authenticator = registerPasskey($this->holder);

    $asked = payoutChange($this->holder);
    $options = $asked->approval['passkey_options'];
    $approval = approvalOf($asked);

    expect($asked->approval['method'])->toBe('passkey')
        ->and($options['userVerification'])->toBe('required')
        ->and(substr(base64UrlDecode($options['challenge']), PasskeyCeremony::APPROVAL_NONCE_BYTES))->toBe(ApprovalBinding::bytes($approval->binding));

    $assertion = $authenticator->assert($options, app(PasskeyCeremony::class)->userHandle($this->holder));

    expect(payoutChange($this->holder, ['approval_id' => $approval->id, 'approval_assertion' => $assertion], ran: $ran))->toBe('changed')
        ->and($ran)->toBe(1);
});

it('refuses a passkey assertion made for another challenge', function (): void {
    definePayoutChange();
    $authenticator = registerPasskey($this->holder);
    $asked = payoutChange($this->holder);

    $answer = payoutChange($this->holder, ['approval_id' => $asked->approval['id'], 'approval_assertion' => passkeyAssertion($this->holder, $authenticator)], ran: $ran);

    expect($answer)->toBeInstanceOf(ApprovalFailedException::class)->and($ran)->toBe(0);
});

it('approves with an authenticator app code, once per time step', function (): void {
    definePayoutChange();
    [, $secret] = enrolTotp($this->holder);

    $asked = payoutChange($this->holder);

    expect($asked->approval['method'])->toBe('totp')
        ->and(payoutChange($this->holder, ['approval_id' => $asked->approval['id'], 'approval_code' => totpCode($secret)]))->toBe('changed');

    $again = payoutChange($this->holder);

    expect(payoutChange($this->holder, ['approval_id' => $again->approval['id'], 'approval_code' => totpCode($secret)]))->toBeInstanceOf(ApprovalFailedException::class);
});

it('lets the holder switch to another usable method', function (): void {
    definePayoutChange();
    enrolTotp($this->holder);

    $asked = payoutChange($this->holder, ['approval_method' => 'email']);

    expect($asked->approval['method'])->toBe('email')
        ->and($asked->approval['methods'])->toBe(['totp', 'email'])
        ->and($this->channel->sent)->toHaveCount(1);
});

it('refuses a method the holder cannot use', function (): void {
    definePayoutChange();

    $asked = payoutChange($this->holder, ['approval_method' => 'passkey']);

    expect($asked)->toBeInstanceOf(ApprovalFailedException::class)->and($asked->status())->toBe(422);
});

it('holds the method to the strongest minimum of the definition and the policies', function (?string $definition, ?string $policy, string $expected): void {
    definePayoutChange(minimum: $definition);
    enrolTotp($this->holder);
    ApprovalPolicyModel::query()->create(['action' => '*', 'mode' => 'required', 'min_method' => $policy]);

    $asked = payoutChange($this->holder);

    expect($expected === 'unavailable' ? $asked->problem : $asked->approval['method'])->toBe($expected === 'unavailable' ? 'approval_unavailable' : $expected);
})->with([
    'none' => [null, null, 'totp'],
    'definition' => ['totp', null, 'totp'],
    'policy' => [null, 'passkey', 'unavailable'],
    'strongest wins' => ['email', 'totp', 'totp'],
]);

it('narrows and orders the methods by the definition', function (): void {
    definePayoutChange(methods: ['email', 'totp']);
    enrolTotp($this->holder);

    expect(payoutChange($this->holder)->approval['method'])->toBe('email');
});

it('sends codes to a confirmed method, then a verified destination, then the verified account email', function (): void {
    definePayoutChange(methods: ['email']);
    VerifiedDestinationModel::query()->create(['user_id' => (string) $this->holder->getKey(), 'type' => 'email', 'destination' => 'finance@example.com', 'destination_masked' => Mask::destination('finance@example.com'), 'destination_hash' => DestinationHash::of('email', 'finance@example.com'), 'verified_at' => now()]);

    payoutChange($this->holder);

    expect($this->channel->sent[0]['destination'])->toBe('finance@example.com');
});

it('never sends to an account email nobody verified', function (): void {
    definePayoutChange();

    expect(payoutChange(user(['email_verified_at' => null]))->problem)->toBe('approval_unavailable')
        ->and($this->channel->sent)->toBe([]);
});

it('offers SMS only while it is strictly enabled', function (mixed $enabled, string $expected): void {
    definePayoutChange(methods: ['sms']);
    enrolOneTimeCode($this->holder, $this->channel, 'sms');
    $this->channel->sent = [];
    config()->set('guardian.approvals.methods.sms.enabled', $enabled);

    $asked = payoutChange($this->holder);

    expect($asked instanceof ApprovalRequiredException ? 'sms' : $asked->problem)->toBe($expected);
})->with([
    'true' => [true, 'sms'],
    'false' => [false, 'approval_unavailable'],
    'string' => ['true', 'approval_unavailable'],
]);

it('states the action in the code message', function (): void {
    definePayoutChange();

    payoutChange($this->holder);

    expect($this->channel->lastMessage()?->title)->toBe('Change payout account')
        ->and($this->channel->lastMessage()?->minutes)->toBe(10)
        ->and(strlen($this->channel->lastCode()))->toBe(6);
});

it('uses the longer code and shorter life a definition asks for', function (): void {
    definePayoutChange(codePolicy: new ApprovalCodePolicy(length: 8, ttlMinutes: 5, maxAttempts: 3));

    payoutChange($this->holder);

    expect(strlen($this->channel->lastCode()))->toBe(8)
        ->and(ApprovalModel::query()->sole()->max_attempts)->toBe(3)
        ->and(ApprovalModel::query()->sole()->expires_at->diffInMinutes(now(), true))->toBeLessThanOrEqual(5.0);
});

it('accepts a code only for the approval it was sent for', function (): void {
    definePayoutChange();
    definePayoutChange(key: 'api-tokens.create');

    payoutChange($this->holder);
    $code = $this->channel->lastCode();
    $other = payoutChange($this->holder, action: 'api-tokens.create');

    expect(payoutChange($this->holder, ['approval_id' => $other->approval['id'], 'approval_code' => $code], action: 'api-tokens.create'))->toBeInstanceOf(ApprovalFailedException::class);
});
