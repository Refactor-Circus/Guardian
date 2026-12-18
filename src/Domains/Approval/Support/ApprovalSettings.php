<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Support;

use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalCodePolicy;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalMode;

/**
 * `guardian.approvals.*`, read with a cast and a default for every key (a
 * published config may be older than the package), the kill switches
 * strictly (D-007, W-6) and the code policy held to its floors (D-006).
 */
final class ApprovalSettings
{
    public function __construct(private readonly Repository $config) {}

    /**
     * Off only when explicitly false: a missing or odd value keeps the gate
     * on (fail closed).
     */
    public function enabled(): bool
    {
        return $this->config->get('guardian.approvals.enabled', true) !== false;
    }

    public function smsEnabled(): bool
    {
        return $this->config->get('guardian.approvals.methods.sms.enabled', true) === true;
    }

    public function optOutsEnabled(): bool
    {
        return $this->config->get('guardian.approvals.opt_outs.enabled', false) === true;
    }

    public function accountEmail(): bool
    {
        return $this->config->get('guardian.approvals.methods.account_email', true) === true;
    }

    public function defaultMode(): ApprovalMode
    {
        $mode = $this->config->get('guardian.approvals.default_mode');

        return is_string($mode) ? ApprovalMode::tryFrom($mode) ?? ApprovalMode::Required : ApprovalMode::Required;
    }

    /**
     * @return list<string>
     */
    public function methodOrder(): array
    {
        $order = $this->config->get('guardian.approvals.methods.order');

        return is_array($order) && $order !== [] ? array_values(array_filter($order, is_string(...))) : ['passkey', 'totp', 'email', 'sms'];
    }

    public function codePolicy(): ApprovalCodePolicy
    {
        return (new ApprovalCodePolicy(
            length: $this->int('code.length', 6),
            ttlMinutes: $this->int('code.ttl_minutes', 10),
            maxAttempts: $this->int('code.max_attempts', 5),
        ))->floored();
    }

    public function resendInterval(): int
    {
        return max($this->int('resend.interval_seconds', 60), 0);
    }

    public function resendLimit(): int
    {
        return max($this->int('resend.limit', 3), 1);
    }

    /**
     * A cap under `caps`, or null when switched off.
     */
    public function cap(string $key, int $default): ?int
    {
        $value = $this->config->get('guardian.approvals.caps.'.$key, $default);

        return $value === null ? null : (is_numeric($value) ? max((int) $value, 1) : $default);
    }

    private function int(string $key, int $default): int
    {
        $value = $this->config->get('guardian.approvals.'.$key, $default);

        return is_numeric($value) ? (int) $value : $default;
    }
}
