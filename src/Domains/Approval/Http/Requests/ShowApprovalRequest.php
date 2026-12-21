<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\Approval\Actions\ShowApprovalAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesApprovals;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalResource;
use RefactorCircus\Guardian\Http\Requests\Request;

final class ShowApprovalRequest extends Request
{
    use NamesApprovals;

    protected function self(): ?Model
    {
        return $this->holdsNamedApproval() ? $this->actor() : null;
    }

    public function rules(): array
    {
        return [];
    }

    public function persist(): JsonResponse
    {
        return (new ApprovalResource(app(ShowApprovalAction::class)->execute($this->approval())))->response();
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
