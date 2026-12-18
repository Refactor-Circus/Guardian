<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Http\Requests;

use Illuminate\Http\Exceptions\HttpResponseException;
use RefactorCircus\Guardian\Domains\OAuth\Passport\PassportClients;

/**
 * A protocol endpoint the client authenticates to (RFC 6749 §2.3.1):
 * revocation and introspection. Bad credentials answer 401
 * `invalid_client`, with a Basic challenge when Basic was tried (§5.2).
 */
abstract class ClientAuthenticatedRequest extends ProtocolRequest
{
    private ?string $clientId = null;

    /**
     * Whether a public client may call this endpoint with its `client_id`
     * alone.
     */
    abstract protected function allowsPublicClients(): bool;

    /**
     * Whether this authenticated client may call this endpoint.
     */
    protected function permits(string $clientId, bool $confidential): bool
    {
        return true;
    }

    public function authorize(): bool
    {
        $client = app(PassportClients::class)->authenticate($this, $this->allowsPublicClients());

        if ($client === null || ! $this->permits($client['id'], $client['confidential'])) {
            $basic = str_starts_with(strtolower((string) $this->headers->get('Authorization', '')), 'basic ');

            throw new HttpResponseException(self::error('invalid_client', 'Client authentication failed.', 401, $basic ? ['WWW-Authenticate' => 'Basic realm="oauth"'] : []));
        }

        $this->clientId = $client['id'];

        return true;
    }

    protected function client(): string
    {
        return (string) $this->clientId;
    }
}
