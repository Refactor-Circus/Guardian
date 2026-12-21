<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Tests\Fixtures\Approvals;

use RefactorCircus\Guardian\Domains\Approval\Contracts\ApprovalDefinition;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalCodePolicy;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalNotice;

/**
 * A protected action for tests: changing where payouts go. Each test
 * shapes it through the constructor (key, methods, minimum, bypass,
 * notice, code policy).
 */
final readonly class PayoutChangeDefinition implements ApprovalDefinition
{
    /**
     * @param  list<string>  $methods
     */
    public function __construct(
        private string $key = 'payouts.account.change',
        private array $methods = [],
        private ?string $minimum = null,
        private bool $bypass = true,
        private ?ApprovalNotice $notice = null,
        private ?ApprovalCodePolicy $codePolicy = null,
        private string $title = 'Change payout account',
    ) {}

    public function key(): string
    {
        return $this->key;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function summary(array $parameters): array
    {
        $account = $parameters['account'] ?? '';

        return [
            'Account' => '••••'.substr(is_scalar($account) ? (string) $account : '', -4),
            'Amount' => is_scalar($parameters['amount'] ?? null) ? (string) $parameters['amount'] : '',
        ];
    }

    public function methods(): array
    {
        return $this->methods;
    }

    public function minimumMethod(): ?string
    {
        return $this->minimum;
    }

    public function codePolicy(): ?ApprovalCodePolicy
    {
        return $this->codePolicy;
    }

    public function allowsStaffBypass(): bool
    {
        return $this->bypass;
    }

    public function optOutNotice(): ?ApprovalNotice
    {
        return $this->notice;
    }
}
