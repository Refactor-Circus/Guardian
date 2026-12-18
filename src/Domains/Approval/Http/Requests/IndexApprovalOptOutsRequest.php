<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\Approval\Actions\ListApprovalOptOutsAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesOwnApprovalSettings;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalOptOutResource;
use RefactorCircus\Guardian\Http\Requests\Request;

final class IndexApprovalOptOutsRequest extends Request
{
    use NamesOwnApprovalSettings;

    public function rules(): array
    {
        return [];
    }

    public function persist(): JsonResponse
    {
        return ApprovalOptOutResource::collection(app(ListApprovalOptOutsAction::class)->execute($this->actorKey()))->response();
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
