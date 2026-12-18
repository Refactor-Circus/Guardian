<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Guardian\Domains\Approval\Actions\RevokeApprovalOptOutAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesOwnApprovalSettings;
use RefactorCircus\Guardian\Domains\Approval\Data\RevokeApprovalOptOutData;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalOptOutResource;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class RevokeApprovalOptOutMcpRequest extends Request
{
    use NamesOwnApprovalSettings;

    protected function rules(): array
    {
        return RevokeApprovalOptOutData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new ApprovalOptOutResource(app(RevokeApprovalOptOutAction::class)->execute($this->holder(), RevokeApprovalOptOutData::fromValidated($validated))))->toStructuredResponse();
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
