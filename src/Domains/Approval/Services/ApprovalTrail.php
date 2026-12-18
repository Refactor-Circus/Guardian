<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalEventType;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalEventModel;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\SecurityEvent\Actions\RecordSecurityEventAction;
use RefactorCircus\Guardian\Domains\SecurityEvent\Data\RecordSecurityEventData;
use RefactorCircus\Guardian\Domains\SecurityEvent\Enums\SecurityEventType;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\UserKeys;

/**
 * Appends to an approval's trail (criterion 22) and records the outcomes
 * that matter to the account's security in the security log (criterion
 * 27). Callers pass only identifiers and reasons, never a code, a challenge
 * or a destination. Called inside the action's transaction.
 */
final class ApprovalTrail
{
    /**
     * The trail entries that also go to the security log.
     *
     * @var array<string, SecurityEventType>
     */
    private const array LOGGED = [
        'approved' => SecurityEventType::ApprovalApproved,
        'denied' => SecurityEventType::ApprovalDenied,
        'wrong_code' => SecurityEventType::ApprovalFailed,
        'bypassed' => SecurityEventType::ApprovalBypassed,
        'skipped' => SecurityEventType::ApprovalSkipped,
    ];

    public function __construct(private readonly RecordSecurityEventAction $log) {}

    /**
     * @param  array<string, mixed>  $context
     */
    public function record(ApprovalModel $approval, ApprovalEventType $type, ?Authenticatable $actor = null, array $context = [], ?string $method = null): ApprovalEventModel
    {
        $event = ApprovalEventModel::query()->create([
            'approval_id' => $approval->id,
            'type' => $type,
            'method' => $method ?? $approval->method,
            'actor_id' => $actor === null ? null : (string) UserKeys::of($actor),
            'context' => $context === [] ? null : $context,
        ]);

        $logged = self::LOGGED[$type->value] ?? null;

        if ($logged !== null) {
            $this->security($logged, $approval->holder_id, ['approval_id' => $approval->id, 'action' => $approval->action, 'method' => $method ?? $approval->method] + $context);
        }

        return $event;
    }

    /**
     * Record a security event about a user, with the current request's
     * address.
     *
     * @param  array<string, mixed>  $context
     */
    public function security(SecurityEventType $type, string $user, array $context = []): void
    {
        $request = app()->bound('request') ? app('request') : null;

        $this->log->execute(new RecordSecurityEventData(
            type: $type,
            user: $user,
            ip: $request instanceof Request ? $request->ip() : null,
            userAgent: $request instanceof Request ? $request->userAgent() : null,
            context: $context,
        ));
    }
}
