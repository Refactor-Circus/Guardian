<?php

declare(strict_types=1);

use RefactorCircus\Guardian\Domains\Approval\Contracts\ApprovalDefinition;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalCodePolicy;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalNotice;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\InvalidApprovalDefinitionException;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\UnknownApprovalDefinitionException;
use RefactorCircus\Guardian\Facades\Approvals;
use RefactorCircus\Guardian\Tests\Fixtures\Approvals\PayoutChangeDefinition;

require_once __DIR__.'/helpers.php';

// Criterion 1: definitions are registered, checked and looked up by key.

it('registers definitions and lists their keys', function (): void {
    definePayoutChange();
    definePayoutChange(key: 'api-tokens.create');

    expect(Approvals::definitions())->toBe(['api-tokens.create', 'payouts.account.change']);
});

it('refuses a malformed key, an empty title or an unknown minimum method', function (PayoutChangeDefinition $definition, string $message): void {
    expect(fn () => Approvals::define($definition))->toThrow(InvalidApprovalDefinitionException::class, $message);
})->with([
    'key' => [fn () => new PayoutChangeDefinition(key: 'Payouts Change'), 'must be dotted lowercase'],
    'title' => [fn () => new PayoutChangeDefinition(title: ' '), 'needs a title'],
    'method' => [fn () => new PayoutChangeDefinition(minimum: 'carrier-pigeon'), 'unknown method [carrier-pigeon]'],
]);

it('refuses a key another definition already holds', function (): void {
    definePayoutChange();

    $other = new class implements ApprovalDefinition
    {
        public function key(): string
        {
            return 'payouts.account.change';
        }

        public function title(): string
        {
            return 'Other';
        }

        public function summary(array $parameters): array
        {
            return [];
        }

        public function methods(): array
        {
            return [];
        }

        public function minimumMethod(): ?string
        {
            return null;
        }

        public function codePolicy(): ?ApprovalCodePolicy
        {
            return null;
        }

        public function allowsStaffBypass(): bool
        {
            return false;
        }

        public function optOutNotice(): ?ApprovalNotice
        {
            return null;
        }
    };

    expect(fn () => Approvals::define($other))->toThrow(InvalidApprovalDefinitionException::class, 'already registered');
});

it('refuses to run an action nobody registered rather than run it ungated', function (): void {
    $ran = 0;

    expect(fn () => Approvals::run('payouts.unknown', user(), [], function () use (&$ran): void {
        $ran++;
    }))->toThrow(UnknownApprovalDefinitionException::class);

    expect($ran)->toBe(0);
});

it('holds code policies to the NIST floors and keeps the stronger of two', function (): void {
    expect((new ApprovalCodePolicy(length: 4, ttlMinutes: 60, maxAttempts: 50))->floored())
        ->toEqual(new ApprovalCodePolicy(length: 6, ttlMinutes: 10, maxAttempts: 5))
        ->and((new ApprovalCodePolicy(6, 10, 5))->strengthenedBy(new ApprovalCodePolicy(8, 5, 3)))
        ->toEqual(new ApprovalCodePolicy(8, 5, 3))
        ->and((new ApprovalCodePolicy(8, 5, 3))->strengthenedBy(new ApprovalCodePolicy(6, 10, 5)))
        ->toEqual(new ApprovalCodePolicy(8, 5, 3));
});
