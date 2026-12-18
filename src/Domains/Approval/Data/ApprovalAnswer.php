<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Data;

use Illuminate\Http\Request;
use SensitiveParameter;

/**
 * What a caller sends back to a gated action (criteria 2, 24, 26): the
 * approval it answers (`approval_id`), its code (`approval_code`) or
 * passkey assertion (`approval_assertion`), the method it wants
 * (`approval_method`), or a request to send the challenge again
 * (`resend`). All optional: the first call sends none.
 */
final readonly class ApprovalAnswer
{
    /**
     * @param  array<string, mixed>|null  $assertion
     */
    public function __construct(
        public ?string $approvalId = null,
        #[SensitiveParameter] public ?string $code = null,
        public ?array $assertion = null,
        public ?string $method = null,
        public bool $resend = false,
    ) {}

    /**
     * From a tool's arguments or a request's input.
     *
     * @param  array<string, mixed>  $input
     */
    public static function fromArray(array $input): self
    {
        $string = fn (string $key): ?string => isset($input[$key]) && is_scalar($input[$key]) && trim((string) $input[$key]) !== '' ? trim((string) $input[$key]) : null;
        $assertion = $input['approval_assertion'] ?? null;
        $assertion = is_array($assertion) && $assertion !== [] ? array_filter($assertion, is_string(...), ARRAY_FILTER_USE_KEY) : null;

        return new self(
            approvalId: $string('approval_id'),
            code: $string('approval_code'),
            assertion: $assertion,
            method: $string('approval_method'),
            resend: filter_var($input['resend'] ?? false, FILTER_VALIDATE_BOOLEAN),
        );
    }

    public static function fromRequest(Request $request): self
    {
        /** @var array<string, mixed> $input */
        $input = $request->only(['approval_id', 'approval_code', 'approval_assertion', 'approval_method', 'resend']);

        return self::fromArray($input);
    }

    /**
     * Whether it answers a challenge (a code or an assertion).
     */
    public function answers(): bool
    {
        return $this->code !== null || $this->assertion !== null;
    }

    /**
     * The rules a request or tool validates these fields with.
     *
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            'approval_id' => ['sometimes', 'nullable', 'string', 'size:26'],
            'approval_code' => ['sometimes', 'nullable', 'string', 'max:64'],
            'approval_assertion' => ['sometimes', 'nullable', 'array'],
            'approval_method' => ['sometimes', 'nullable', 'string', 'max:32'],
            'resend' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Never dumped with the code in it.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return ['approvalId' => $this->approvalId, 'code' => $this->code === null ? null : '[redacted]', 'assertion' => $this->assertion === null ? null : '[redacted]', 'method' => $this->method, 'resend' => $this->resend];
    }
}
