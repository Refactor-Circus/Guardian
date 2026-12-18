<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

use RefactorCircus\Keystone\Data\Data;
use SensitiveParameter;

/**
 * Input for ApproveApprovalAction: the holder's code (email, SMS or TOTP)
 * or passkey assertion.
 */
final readonly class ApproveApprovalData extends Data
{
    /**
     * @param  array<string, mixed>|null  $assertion
     */
    public function __construct(
        #[SensitiveParameter] public ?string $code = null,
        public ?array $assertion = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'code' => ['required_without:assertion', 'nullable', 'string', 'max:64'],
            'assertion' => ['required_without:code', 'nullable', 'array'],
        ];
    }

    /**
     * Never dumped with the code in it.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return ['code' => $this->code === null ? null : '[redacted]', 'assertion' => $this->assertion === null ? null : '[redacted]'];
    }
}
