<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\Approval\Actions\StartDestinationVerificationAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesOwnApprovalSettings;
use RefactorCircus\Guardian\Domains\Approval\Data\StartDestinationVerificationData;
use RefactorCircus\Guardian\Domains\Approval\Resources\VerifiedDestinationResource;
use RefactorCircus\Guardian\Http\Requests\Request;

final class StoreDestinationRequest extends Request
{
    use NamesOwnApprovalSettings;

    public function rules(): array
    {
        return StartDestinationVerificationData::rules();
    }

    public function persist(): JsonResponse
    {
        $destination = app(StartDestinationVerificationAction::class)->execute($this->holder(), StartDestinationVerificationData::fromValidated($this->validated()));

        return (new VerifiedDestinationResource($destination))->response()->setStatusCode(202);
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
