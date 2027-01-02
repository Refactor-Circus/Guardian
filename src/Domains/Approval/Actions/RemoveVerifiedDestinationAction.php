<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\Approval\Events\DestinationRemovedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\DestinationRemovingActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Events\DestinationRemovingFailedActionEvent;
use RefactorCircus\Guardian\Domains\Approval\Models\VerifiedDestinationModel;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalTrail;
use RefactorCircus\Guardian\Domains\SecurityEvent\Enums\SecurityEventType;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class RemoveVerifiedDestinationAction extends Action
{
    public function __construct(private readonly ApprovalTrail $trail) {}

    /**
     * Forget a destination (D-010, criterion 29): it no longer receives
     * approval codes, and `DestinationRemovedActionEvent` tells mirrors.
     */
    protected function handle(VerifiedDestinationModel $destination): void
    {
        DestinationRemovingActionEvent::dispatch($destination);

        try {
            DB::transaction(function () use ($destination): void {
                $destination->delete();

                if ($destination->verified_at !== null) {
                    $this->trail->security(SecurityEventType::DestinationRemoved, $destination->user_id, ['type' => $destination->type, 'destination' => $destination->destination_masked]);
                }
            });
        } catch (Throwable $exception) {
            DestinationRemovingFailedActionEvent::dispatch($exception, $destination);

            throw $exception;
        }

        DestinationRemovedActionEvent::dispatch($destination);
    }
}
