<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\Approval\Actions\ListApprovalsAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesApprovals;
use RefactorCircus\Guardian\Domains\Approval\Data\ListApprovalsData;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalResource;
use RefactorCircus\Guardian\Http\Requests\Request;

final class IndexApprovalsRequest extends Request
{
    use NamesApprovals;

    public function rules(): array
    {
        return ListApprovalsData::rules();
    }

    public function persist(): JsonResponse
    {
        return ApprovalResource::collection(app(ListApprovalsAction::class)->execute(ListApprovalsData::fromValidated($this->validated())))->response();
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
