<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Mcp\Requests;

use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Guardian\Domains\OAuth\Actions\ListOAuthGrantsAction;
use RefactorCircus\Guardian\Domains\OAuth\Concerns\NamesOAuthSubjects;
use RefactorCircus\Guardian\Domains\OAuth\Resources\OAuthGrantResource;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class ListOAuthGrantsMcpRequest extends Request
{
    use NamesOAuthSubjects;

    protected function authorize(): bool
    {
        return $this->actor() !== null && parent::authorize();
    }

    protected function self(): ?Model
    {
        return $this->actor();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return OAuthGrantResource::collection(app(ListOAuthGrantsAction::class)->execute($this->signedIn()))->toStructuredResponse();
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
