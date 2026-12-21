<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use RefactorCircus\Keystone\Http\Requests\Request;

/**
 * An OAuth protocol endpoint: public (the client, not a user, is who
 * calls it) and answering RFC 6749 §5.2 error bodies, never Laravel's
 * validation shape, because OAuth clients parse `error`.
 */
abstract class ProtocolRequest extends Request
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @param  array<string, string>  $headers
     */
    protected static function error(string $error, string $description, int $status = 400, array $headers = []): JsonResponse
    {
        return new JsonResponse(['error' => $error, 'error_description' => $description], $status, $headers + ['Cache-Control' => 'no-store']);
    }

    protected function errorFor(Validator $validator): string
    {
        return 'invalid_request';
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(self::error($this->errorFor($validator), (string) $validator->errors()->first()));
    }
}
