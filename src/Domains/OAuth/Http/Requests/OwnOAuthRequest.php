<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Guardian\Domains\OAuth\Concerns\NamesOAuthSubjects;
use RefactorCircus\Guardian\Http\Requests\Request;

/**
 * A request about the signed-in user's own connected apps: any signed-in
 * user may make it.
 */
abstract class OwnOAuthRequest extends Request
{
    use NamesOAuthSubjects;

    public function authorize(): bool
    {
        return $this->actor() !== null && parent::authorize();
    }

    protected function self(): ?Model
    {
        return $this->actor();
    }

    protected function argument(string $key): mixed
    {
        return $this->route($key) ?? $this->input($key);
    }
}
