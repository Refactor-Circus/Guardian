<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Guardian\Domains\Approval\Actions\RemoveVerifiedDestinationAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesOwnApprovalSettings;
use RefactorCircus\Guardian\Http\Requests\Request;

final class DestroyDestinationRequest extends Request
{
    use NamesOwnApprovalSettings;

    public function rules(): array
    {
        return [];
    }

    public function persist(): JsonResponse
    {
        app(RemoveVerifiedDestinationAction::class)->execute($this->destination());

        return new JsonResponse(null, 204);
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
