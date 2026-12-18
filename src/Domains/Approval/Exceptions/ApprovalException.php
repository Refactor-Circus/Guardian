<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Exceptions;

use RefactorCircus\Guardian\Exceptions\GuardianException;
use Symfony\Component\HttpFoundation\Response;

/**
 * An outcome of the approval gate the caller must act on (D-008, criterion
 * 25), rendered as an RFC 9457 problem document: `type`
 * (`urn:guardian:problem:{code}`), `title`, `status`, `detail`, the short
 * `code`, the `approval` (id, action, status, method, usable methods,
 * masked destination, expiry, title and summary; passkey options when the
 * method is a passkey) and, when rate limited, `retry_after` with a
 * `Retry-After` header. MCP tools answer the same fields (`toArray()`).
 */
abstract class ApprovalException extends GuardianException
{
    /**
     * @param  array<string, mixed>|null  $approval
     */
    public function __construct(
        string $detail,
        public readonly string $problem,
        int $status,
        public readonly ?array $approval = null,
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($detail);

        $this->status = $status;
    }

    public function status(): int
    {
        return $this->status;
    }

    /**
     * The problem document's fields.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'type' => 'urn:guardian:problem:'.$this->problem,
            'title' => __('guardian::guardian.approval_problem_'.$this->problem),
            'status' => $this->status,
            'detail' => $this->getMessage(),
            'code' => $this->problem,
            'approval' => $this->approval,
            'retry_after' => $this->retryAfter,
        ], fn (mixed $value): bool => $value !== null);
    }

    public function render(): Response
    {
        $headers = ['Content-Type' => 'application/problem+json'];

        if ($this->retryAfter !== null) {
            $headers['Retry-After'] = (string) $this->retryAfter;
        }

        return new Response(json_encode($this->toArray(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES), $this->status, $headers);
    }
}
