<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\Approval\Actions\RevokeApprovalOptOutAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesOwnApprovalSettings;
use RefactorCircus\Guardian\Domains\Approval\Data\RevokeApprovalOptOutData;
use RefactorCircus\Guardian\Http\Requests\Request;

final class DestroyApprovalOptOutRequest extends Request
{
    use NamesOwnApprovalSettings;

    public function rules(): array
    {
        return [];
    }

    public function persist(): JsonResponse
    {
        app(RevokeApprovalOptOutAction::class)->execute($this->holder(), new RevokeApprovalOptOutData(is_scalar($this->route('action')) ? (string) $this->route('action') : ''));

        return new JsonResponse(null, 204);
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
