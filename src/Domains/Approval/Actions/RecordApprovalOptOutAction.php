<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Guardian\Domains\Approval\Data\RecordApprovalOptOutData;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalOptOutRecordedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalOptOutRecordingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\ApprovalOptOutRecordingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalConsentModel;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalDefinitions;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalTrail;
use RefactorCircus\Guardian\Domains\Approval\Support\ApprovalSettings;
use RefactorCircus\Guardian\Domains\SecurityEvent\Enums\SecurityEventType;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\UserKeys;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class RecordApprovalOptOutAction extends Action
{
    public function __construct(
        private readonly ApprovalDefinitions $definitions,
        private readonly ApprovalSettings $settings,
        private readonly ApprovalTrail $trail,
    ) {}

    /**
     * The holder opts out of approvals for an action (D-009, W-5,
     * criterion 20): only while opt-outs are on, for a definition that
     * offers a notice, and only for the notice's current version. An
     * earlier opt-out of the same action is replaced. It takes effect only
     * where a policy makes the action `optional_opt_out`.
     *
     * @throws ValidationException
     */
    protected function handle(Authenticatable $holder, RecordApprovalOptOutData $data, string $source = 'http'): ApprovalConsentModel
    {
        ApprovalOptOutRecordingActionEvent::dispatch($data);

        try {
            $notice = $this->definitions->has($data->action) ? $this->definitions->get($data->action)->optOutNotice() : null;

            if ($notice === null || ! $this->settings->optOutsEnabled()) {
                throw ValidationException::withMessages(['action' => __('guardian::guardian.approval_opt_out_not_offered')]);
            }

            if ($data->noticeVersion !== $notice->version) {
                throw ValidationException::withMessages(['notice_version' => __('guardian::guardian.approval_opt_out_stale_notice', ['version' => $notice->version])]);
            }

            $user = (string) UserKeys::of($holder);

            $consent = DB::transaction(function () use ($user, $data, $source): ApprovalConsentModel {
                ApprovalConsentModel::query()->activeFor($user)->where('action', $data->action)->get()
                    ->each(fn (ApprovalConsentModel $earlier): bool => $earlier->forceFill(['revoked_at' => now(), 'revoked_by' => $user])->save());

                $consent = ApprovalConsentModel::query()->create([
                    'user_id' => $user,
                    'action' => $data->action,
                    'notice_version' => $data->noticeVersion,
                    'source' => $source,
                    'actor_id' => $user,
                    'accepted_at' => now(),
                ]);

                $this->trail->security(SecurityEventType::ApprovalOptOutRecorded, $user, ['action' => $data->action, 'notice_version' => $data->noticeVersion]);

                return $consent;
            });
        } catch (Throwable $exception) {
            ApprovalOptOutRecordingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        ApprovalOptOutRecordedActionEvent::dispatch($consent);

        return $consent;
    }
}
