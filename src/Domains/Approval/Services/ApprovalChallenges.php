<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\Approval\Contracts\ApprovalDefinition;
use RefactorCircus\Guardian\Domains\Approval\Contracts\ApprovalMethod;
use RefactorCircus\Guardian\Domains\Approval\Contracts\ApprovalRequirement;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalChallenge;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalCodePolicy;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalTarget;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalEventType;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalFailedException;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\Approval\Support\ApprovalPayload;
use RefactorCircus\Guardian\Domains\Approval\Support\ApprovalSettings;
use RefactorCircus\Guardian\Domains\Approval\Support\DestinationHash;
use RefactorCircus\Guardian\Domains\TwoFactor\Exceptions\OneTimeCodeDeliveryException;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\Mask;
use Throwable;

/**
 * Chooses how a holder approves and starts that challenge (criteria 10, 11,
 * 15, 17): the methods the definition allows, in its order or else
 * `guardian.approvals.methods.order`, at least as strong as the policy's
 * and the definition's minimum, that the holder can use. Past the day's SMS
 * ceiling, texts drop out and email takes over. A send that fails fails
 * closed: the approval is cancelled and the gate answers 503.
 */
final class ApprovalChallenges
{
    public function __construct(
        private readonly ApprovalMethods $methods,
        private readonly ApprovalRequirement $requirement,
        private readonly ApprovalSettings $settings,
        private readonly ApprovalLimits $limits,
        private readonly ApprovalTrail $trail,
    ) {}

    /**
     * The methods the holder can approve this action with, strongest
     * preference first, with where each would go.
     *
     * @return array<string, ApprovalTarget>
     */
    public function candidates(Authenticatable $holder, ApprovalDefinition $definition): array
    {
        $configured = $this->settings->methodOrder();
        $allowed = $definition->methods();
        $order = $allowed === [] ? $configured : array_values(array_intersect($allowed, $configured));
        $minimum = $this->minimumStrength($holder, $definition);
        $candidates = [];

        foreach ($order as $name) {
            $method = $this->methods->get($name);

            if ($method === null || $method->strength() < $minimum || ($name === 'sms' && ! $this->limits->smsAvailable())) {
                continue;
            }

            $target = $method->target($holder);

            if ($target !== null) {
                $candidates[$name] = $target;
            }
        }

        return $candidates;
    }

    /**
     * The code policy for this action: the configured one, strengthened by
     * the definition's, held to the floors.
     */
    public function codePolicy(ApprovalDefinition $definition): ApprovalCodePolicy
    {
        return $this->settings->codePolicy()->strengthenedBy($definition->codePolicy());
    }

    /**
     * Start the approval's challenge by the asked-for method (or the first
     * usable one) and record the send.
     *
     * @return array{0: ApprovalChallenge, 1: list<string>}
     *
     * @throws ApprovalFailedException
     */
    public function start(ApprovalModel $approval, Authenticatable $holder, ApprovalDefinition $definition, ?string $asked = null): array
    {
        $candidates = $this->candidates($holder, $definition);
        $names = array_keys($candidates);

        if ($asked !== null && ! isset($candidates[$asked])) {
            throw ApprovalFailedException::invalid(__('guardian::guardian.approval_method_unusable', ['method' => $asked]), ApprovalPayload::of($approval, $names));
        }

        $name = $asked ?? $names[0] ?? null;
        $method = $name === null ? null : $this->methods->get($name);

        if ($name === null || ! $method instanceof ApprovalMethod) {
            throw ApprovalFailedException::unavailable(__('guardian::guardian.approval_unavailable', ['reason' => __('guardian::guardian.approval_no_method')]), ApprovalPayload::of($approval));
        }

        $target = $candidates[$name];
        $destinationHash = $target->destination === null ? null : DestinationHash::of($name, $target->destination);

        if ($target->destination !== null) {
            $this->limits->ensureCanSend($approval->holder_id, $destinationHash);
        }

        try {
            $challenge = $method->start($approval, $holder, $target, $this->codePolicy($definition));
        } catch (OneTimeCodeDeliveryException $exception) {
            $this->failed($approval, $name, $exception);
        }

        DB::transaction(function () use ($approval, $name, $target, $destinationHash): void {
            $approval->forceFill([
                'method' => $name,
                'destination' => $target->destination,
                'destination_masked' => $target->destination === null ? null : Mask::destination($target->destination),
                'destination_hash' => $destinationHash,
                'sends' => $approval->sends + 1,
                'last_sent_at' => now(),
            ])->save();

            $this->trail->record($approval, ApprovalEventType::ChallengeSent, null, array_filter(['destination' => $approval->destination_masked]), $name);
        });

        if ($target->destination !== null) {
            $this->limits->sent($approval->holder_id, $destinationHash, $name === 'sms');
        }

        return [$challenge, $names];
    }

    /**
     * The challenge of an approval already waiting, shown again without a
     * new send: a passkey gets fresh options (its challenge is single-use);
     * a code method shows where the code went.
     */
    public function reissue(ApprovalModel $approval, Authenticatable $holder, ApprovalDefinition $definition): ApprovalChallenge
    {
        $method = $approval->method === null ? null : $this->methods->get($approval->method);

        if ($method !== null && $approval->destination === null) {
            $target = $method->target($holder);

            if ($target !== null) {
                return $method->start($approval, $holder, $target, $this->codePolicy($definition));
            }
        }

        return new ApprovalChallenge(destination: $approval->destination_masked);
    }

    /**
     * The strongest minimum of the holder's policies and the definition.
     */
    public function minimumStrength(Authenticatable $holder, ApprovalDefinition $definition): int
    {
        $rule = $this->requirement->for($holder, $definition);

        return max($this->strength($rule->minimumMethod), $this->strength($definition->minimumMethod()));
    }

    private function strength(?string $method): int
    {
        return $method === null ? 0 : ($this->methods->get($method)?->strength() ?? 0);
    }

    /**
     * @throws ApprovalFailedException
     */
    private function failed(ApprovalModel $approval, string $method, Throwable $exception): never
    {
        DB::transaction(function () use ($approval, $method, $exception): void {
            $this->trail->record($approval, ApprovalEventType::DeliveryFailed, null, ['reason' => class_basename($exception)], $method);
            $approval->forceFill(['status' => ApprovalStatus::Cancelled, 'ended_at' => now(), 'end_reason' => 'delivery_failed'])->save();
        });

        throw ApprovalFailedException::unavailable(__('guardian::guardian.approval_unavailable', ['reason' => __('guardian::guardian.approval_delivery_failed')]), ApprovalPayload::of($approval));
    }
}
