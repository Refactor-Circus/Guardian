<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Guardian\Domains\Approval\Data\RevokeApprovalOptOutData;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalOptOutRevokedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalOptOutRevokingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalOptOutRevokingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalConsentModel;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalTrail;
use RefactorCircus\Guardian\Domains\SecurityEvent\Enums\SecurityEventType;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\UserKeys;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class RevokeApprovalOptOutAction extends Action
{
    public function __construct(private readonly ApprovalTrail $trail) {}

    /**
     * The holder takes back an opt-out (criterion 20): the action needs
     * approval again from the next call. Kept, revoked, for the record.
     *
     * @throws ValidationException
     */
    protected function handle(Authenticatable $holder, RevokeApprovalOptOutData $data): ApprovalConsentModel
    {
        ApprovalOptOutRevokingActionEvent::dispatch($data);

        try {
            $user = (string) UserKeys::of($holder);
            $consent = ApprovalConsentModel::query()->activeFor($user)->where('action', $data->action)->latest('accepted_at')->first()
                ?? throw ValidationException::withMessages(['action' => __('guardian::guardian.approval_opt_out_missing')]);

            DB::transaction(function () use ($consent, $user, $data): void {
                $consent->forceFill(['revoked_at' => now(), 'revoked_by' => $user])->save();
                $this->trail->security(SecurityEventType::ApprovalOptOutRevoked, $user, ['action' => $data->action]);
            });
        } catch (Throwable $exception) {
            ApprovalOptOutRevokingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        ApprovalOptOutRevokedActionEvent::dispatch($consent);

        return $consent;
    }
}
