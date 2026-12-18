<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\Approval\Actions\VerifyDestinationAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesOwnApprovalSettings;
use RefactorCircus\Guardian\Domains\Approval\Data\VerifyDestinationData;
use RefactorCircus\Guardian\Domains\Approval\Resources\VerifiedDestinationResource;
use RefactorCircus\Guardian\Http\Requests\Request;

final class VerifyDestinationRequest extends Request
{
    use NamesOwnApprovalSettings;

    public function rules(): array
    {
        return VerifyDestinationData::rules();
    }

    public function persist(): JsonResponse
    {
        return (new VerifiedDestinationResource(app(VerifyDestinationAction::class)->execute($this->destination(), VerifyDestinationData::fromValidated($this->validated()))))->response();
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
