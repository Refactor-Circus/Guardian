<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Requests;

use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Guardian\Domains\Approval\Actions\SendApprovalChallengeAction;
use RefactorCircus\Guardian\Domains\Approval\Concerns\NamesApprovals;
use RefactorCircus\Guardian\Domains\Approval\Data\SendApprovalChallengeData;
use RefactorCircus\Guardian\Domains\Approval\Resources\ApprovalChallengeResource;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class SendApprovalChallengeMcpRequest extends Request
{
    use NamesApprovals;

    protected function self(): ?Model
    {
        return $this->actor();
    }

    protected function rules(): array
    {
        return ['approval' => ['required', 'string']] + SendApprovalChallengeData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return (new ApprovalChallengeResource(app(SendApprovalChallengeAction::class)->execute($this->holder(), $this->ownApproval(), SendApprovalChallengeData::fromValidated($validated))))->toStructuredResponse();
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
