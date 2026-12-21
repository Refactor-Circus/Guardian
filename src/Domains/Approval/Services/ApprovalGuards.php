<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Services;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalEventType;
use RefactorCircus\Guardian\Domains\Approval\Enums\ApprovalStatus;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalFailedException;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\Approval\Support\ApprovalPayload;

/**
 * The state checks every approval step shares (criteria 3 and 5): a
 * pending (or approved) approval whose time ran out is marked expired on
 * the spot, and an ended one refuses.
 */
final class ApprovalGuards
{
    public function __construct(private readonly ApprovalTrail $trail) {}

    /**
     * @throws ApprovalFailedException
     */
    public function ensurePending(ApprovalModel $approval): void
    {
        $this->ensureLive($approval);

        if ($approval->status !== ApprovalStatus::Pending) {
            throw ApprovalFailedException::invalid(__('guardian::guardian.approval_not_pending'), ApprovalPayload::of($approval));
        }
    }

    /**
     * Refuse an approval that ended or ran out of time (marking it expired).
     *
     * @throws ApprovalFailedException
     */
    public function ensureLive(ApprovalModel $approval): void
    {
        $live = in_array($approval->status, [ApprovalStatus::Pending, ApprovalStatus::Approved], true);

        if ($live && $approval->expired()) {
            $this->expire($approval);

            throw ApprovalFailedException::expired(__('guardian::guardian.approval_expired'), ApprovalPayload::of($approval));
        }

        if ($approval->status === ApprovalStatus::Expired) {
            throw ApprovalFailedException::expired(__('guardian::guardian.approval_expired'), ApprovalPayload::of($approval));
        }

        if (! $live) {
            throw ApprovalFailedException::invalid($approval->status === ApprovalStatus::Consumed
                ? __('guardian::guardian.approval_used')
                : __('guardian::guardian.approval_ended', ['status' => $approval->status->value]), ApprovalPayload::of($approval));
        }
    }

    /**
     * End a live approval as expired, with its trail entry.
     */
    public function expire(ApprovalModel $approval): void
    {
        DB::transaction(function () use ($approval): void {
            $updated = ApprovalModel::query()->whereKey($approval->id)
                ->whereIn('status', [ApprovalStatus::Pending->value, ApprovalStatus::Approved->value])
                ->update(['status' => ApprovalStatus::Expired->value, 'ended_at' => now(), 'end_reason' => 'expired', 'updated_at' => now()]);

            if ($updated === 1) {
                $approval->refresh();
                $this->trail->record($approval, ApprovalEventType::Expired);
            }
        });
    }
}
