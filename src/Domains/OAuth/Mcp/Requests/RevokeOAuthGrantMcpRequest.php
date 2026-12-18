<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Mcp\Requests;

use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Guardian\Domains\OAuth\Actions\RevokeOAuthGrantAction;
use RefactorCircus\Guardian\Domains\OAuth\Concerns\NamesOAuthSubjects;
use RefactorCircus\Guardian\Mcp\Requests\Request;

final class RevokeOAuthGrantMcpRequest extends Request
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

    protected function rules(): array
    {
        return ['grant' => ['required', 'string', 'max:64']];
    }

    protected function handle(array $validated): ResponseFactory
    {
        app(RevokeOAuthGrantAction::class)->execute($this->signedIn(), $this->named('grant'), $this->signedIn());

        return Response::structured(['revoked' => true]);
    }

    protected function argument(string $key): mixed
    {
        return $this->get($key);
    }
}
