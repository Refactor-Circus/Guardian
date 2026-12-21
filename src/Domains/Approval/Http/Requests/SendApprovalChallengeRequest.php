<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\Approval\Actions\SendApprovalChallengeAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesApprovals;
use RefactorCircus\Guardian\Domains\Approval\Data\SendApprovalChallengeData;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalChallengeResource;
use RefactorCircus\Guardian\Http\Requests\Request;

final class SendApprovalChallengeRequest extends Request
{
    use NamesApprovals;

    protected function self(): ?Model
    {
        return $this->actor();
    }

    public function rules(): array
    {
        return SendApprovalChallengeData::rules();
    }

    public function persist(): JsonResponse
    {
        return (new ApprovalChallengeResource(app(SendApprovalChallengeAction::class)->execute($this->holder(), $this->ownApproval(), SendApprovalChallengeData::fromValidated($this->validated()))))->response();
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
