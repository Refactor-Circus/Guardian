<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Guardian\Domains\Approval\Data\StartDestinationVerificationData;
use RefactorCircus\Guardian\Domains\Approval\Events\DestinationVerificationStartedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\DestinationVerificationStartingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\DestinationVerificationStartingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalFailedException;
use RefactorCircus\Guardian\Domains\Approval\Models\VerifiedDestinationModel;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalLimits;
use RefactorCircus\Guardian\Domains\Approval\Support\ApprovalSettings;
use RefactorCircus\Guardian\Domains\Approval\Support\DestinationHash;
use RefactorCircus\Guardian\Domains\TwoFactor\Contracts\OneTimeCodeChannel;
use RefactorCircus\Guardian\Domains\TwoFactor\Exceptions\OneTimeCodeDeliveryException;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\CodeHash;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\Digits;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\Mask;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\UserKeys;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class StartDestinationVerificationAction extends Action
{
    public function __construct(
        private readonly OneTimeCodeChannel $channel,
        private readonly ApprovalLimits $limits,
        private readonly ApprovalSettings $settings,
    ) {}

    /**
     * Send a code to prove a user controls an email address or phone
     * number (D-010, criterion 29), without enabling two-factor. Counted
     * against the same send caps as approval codes. A destination already
     * verified is refused; one waiting for its code gets a new code.
     *
     * @throws ValidationException|ApprovalFailedException
     */
    protected function handle(Authenticatable $user, StartDestinationVerificationData $data): VerifiedDestinationModel
    {
        DestinationVerificationStartingActionEvent::dispatch($data);

        try {
            if (! $this->channel->supports($data->type) || ($data->type === VerifiedDestinationModel::SMS && ! $this->settings->smsEnabled())) {
                throw ValidationException::withMessages(['type' => __('guardian::guardian.destination_unavailable', ['type' => $data->type])]);
            }

            $key = (string) UserKeys::of($user);
            $hash = DestinationHash::of($data->type, $data->destination);
            $existing = VerifiedDestinationModel::query()->ownedBy($key)->where('type', $data->type)->where('destination_hash', $hash)->first();

            if ($existing?->verified_at !== null) {
                throw ValidationException::withMessages(['destination' => __('guardian::guardian.destination_taken')]);
            }

            $this->limits->ensureCanSend($key, $hash);

            $code = Digits::random(6);

            $destination = DB::transaction(function () use ($existing, $key, $data, $hash, $code): VerifiedDestinationModel {
                $destination = $existing ?? new VerifiedDestinationModel;
                $destination->forceFill([
                    'user_id' => $key,
                    'type' => $data->type,
                    'destination' => $data->destination,
                    'destination_masked' => (string) Mask::destination($data->destination),
                    'destination_hash' => $hash,
                    'attempts' => 0,
                    'code_expires_at' => now()->addMinutes(10),
                ])->save();

                $destination->forceFill(['code_hash' => CodeHash::of($code, 'destination:'.$destination->id)])->save();

                return $destination;
            });

            try {
                $this->channel->send($user, $data->type, $data->destination, $code);
            } catch (OneTimeCodeDeliveryException) {
                throw ApprovalFailedException::unavailable(__('guardian::guardian.approval_unavailable', ['reason' => __('guardian::guardian.approval_delivery_failed')]));
            }

            $this->limits->sent($key, $hash, $data->type === VerifiedDestinationModel::SMS);
        } catch (Throwable $exception) {
            DestinationVerificationStartingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        DestinationVerificationStartedActionEvent::dispatch($destination);

        return $destination;
    }
}
