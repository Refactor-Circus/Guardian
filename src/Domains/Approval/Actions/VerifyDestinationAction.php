<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalCodePolicy;
use RefactorCircus\Guardian\Domains\Approval\Data\VerifyDestinationData;
use RefactorCircus\Guardian\Domains\Approval\Events\DestinationVerifiedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\DestinationVerifyingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\DestinationVerifyingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Models\VerifiedDestinationModel;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalTrail;
use RefactorCircus\Guardian\Domains\SecurityEvent\Enums\SecurityEventType;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\CodeHash;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class VerifyDestinationAction extends Action
{
    public function __construct(private readonly ApprovalTrail $trail) {}

    /**
     * Prove the destination with the code sent to it (D-010, criterion
     * 29): within ten minutes, at most five wrong answers. Once verified it
     * can receive approval codes, and `DestinationVerifiedActionEvent` lets
     * a host or sibling package mirror the fact.
     *
     * @throws ValidationException
     */
    protected function handle(VerifiedDestinationModel $destination, VerifyDestinationData $data): VerifiedDestinationModel
    {
        DestinationVerifyingActionEvent::dispatch($destination);

        try {
            if ($destination->verified_at !== null) {
                throw ValidationException::withMessages(['code' => __('guardian::guardian.destination_taken')]);
            }

            if ($destination->code_hash === null || $destination->code_expires_at === null || $destination->code_expires_at->isPast() || $destination->attempts >= ApprovalCodePolicy::MAX_ATTEMPTS) {
                throw ValidationException::withMessages(['code' => __('guardian::guardian.destination_no_code')]);
            }

            $code = preg_replace('/\s+/', '', $data->code) ?? '';

            if (! CodeHash::matches($destination->code_hash, $code, 'destination:'.$destination->id)) {
                DB::transaction(fn (): int => VerifiedDestinationModel::query()->whereKey($destination->id)->increment('attempts'));

                throw ValidationException::withMessages(['code' => __('guardian::guardian.destination_wrong_code')]);
            }

            DB::transaction(function () use ($destination): void {
                $destination->forceFill(['verified_at' => now(), 'code_hash' => null, 'code_expires_at' => null, 'attempts' => 0])->save();
                $this->trail->security(SecurityEventType::DestinationVerified, $destination->user_id, ['type' => $destination->type, 'destination' => $destination->destination_masked]);
            });
        } catch (Throwable $exception) {
            DestinationVerifyingFailedActionEvent::dispatch($exception, $destination);

            throw $exception;
        }

        DestinationVerifiedActionEvent::dispatch($destination);

        return $destination;
    }
}
