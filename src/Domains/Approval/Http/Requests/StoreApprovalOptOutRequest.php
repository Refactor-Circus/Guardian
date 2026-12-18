<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\Approval\Actions\RecordApprovalOptOutAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesOwnApprovalSettings;
use RefactorCircus\Guardian\Domains\Approval\Data\RecordApprovalOptOutData;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalOptOutResource;
use RefactorCircus\Guardian\Http\Requests\Request;

final class StoreApprovalOptOutRequest extends Request
{
    use NamesOwnApprovalSettings;

    public function rules(): array
    {
        return RecordApprovalOptOutData::rules();
    }

    public function persist(): JsonResponse
    {
        $consent = app(RecordApprovalOptOutAction::class)->execute($this->holder(), RecordApprovalOptOutData::fromValidated($this->validated()));

        return (new ApprovalOptOutResource($consent))->response()->setStatusCode(201);
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
