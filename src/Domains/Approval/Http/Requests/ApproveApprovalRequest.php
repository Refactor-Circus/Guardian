<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\Approval\Actions\ApproveApprovalAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesApprovals;
use RefactorCircus\Guardian\Domains\Approval\Data\ApproveApprovalData;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalResource;
use RefactorCircus\Guardian\Http\Requests\Request;

final class ApproveApprovalRequest extends Request
{
    use NamesApprovals;

    protected function self(): ?Model
    {
        return $this->actor();
    }

    public function rules(): array
    {
        return ApproveApprovalData::rules();
    }

    public function persist(): JsonResponse
    {
        return (new ApprovalResource(app(ApproveApprovalAction::class)->execute($this->holder(), $this->ownApproval(), ApproveApprovalData::fromValidated($this->validated()))))->response();
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
