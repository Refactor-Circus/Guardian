<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Passport;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Http\Request;
use Laravel\Passport\Bridge\ClientRepository as BridgeClients;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use RefactorCircus\Guardian\Domains\OAuth\Data\OAuthClientSummary;
use RefactorCircus\Guardian\Domains\OAuth\Data\RegisteredOAuthClient;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthClientModel;

/**
 * Passport's clients, as Guardian's OAuth domain reads and writes them:
 * through Passport's own `ClientRepository` (so secrets are hashed the way
 * Passport hashes them), and RFC 6749 §2.3.1 client authentication for the
 * revocation and introspection endpoints.
 */
final class PassportClients
{
    public function __construct(
        private readonly ClientRepository $clients,
        private readonly BridgeClients $bridge,
    ) {}

    /**
     * Every client, newest first, with its Guardian profile.
     *
     * @return list<OAuthClientSummary>
     */
    public function all(): array
    {
        $profiles = OAuthClientModel::query()->get()->keyBy('client_id');

        return array_values(Passport::client()->newQuery()->latest()->get()
            ->map(fn (Client $client): OAuthClientSummary => $this->summary($client, $profiles->get((string) $client->getKey())))
            ->all());
    }

    public function find(string $id): ?OAuthClientSummary
    {
        $client = Passport::client()->newQuery()->find($id);

        return $client === null ? null : $this->summary($client, OAuthClientModel::query()->where('client_id', $id)->first());
    }

    public function exists(string $id): bool
    {
        return Passport::client()->newQuery()->whereKey($id)->exists();
    }

    /**
     * Client id => name.
     *
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    public function names(array $ids): array
    {
        /** @var array<string, string> */
        return Passport::client()->newQuery()->whereKey($ids)->pluck('name', 'id')->map(fn (mixed $name): string => (string) $name)->all();
    }

    /**
     * An authorization-code client (with refresh tokens). Its secret, when
     * confidential, is in the answer only.
     *
     * @param  list<string>  $redirectUris
     */
    public function create(string $name, array $redirectUris, bool $confidential): RegisteredOAuthClient
    {
        $client = $this->clients->createAuthorizationCodeGrantClient($name, $redirectUris, $confidential);

        return new RegisteredOAuthClient($this->summary($client, null), $client->plain_secret);
    }

    /**
     * @param  list<string>  $redirectUris
     */
    public function update(string $id, string $name, array $redirectUris): void
    {
        $client = Passport::client()->newQuery()->findOrFail($id);

        $this->clients->update($client, $name, $redirectUris);
    }

    /**
     * Revoke the client and every token it holds.
     */
    public function revoke(string $id): void
    {
        $client = Passport::client()->newQuery()->find($id);

        if ($client !== null) {
            $this->clients->delete($client);
        }
    }

    /**
     * The client a request authenticates as (RFC 6749 §2.3.1): HTTP Basic
     * (`client_secret_basic`, form-urlencoded id and secret) or `client_id`
     * and `client_secret` in the body (`client_secret_post`). A public
     * client may send its `client_id` alone when `$allowPublic`. Null when
     * the credentials do not check out.
     *
     * @return array{id: string, confidential: bool}|null
     */
    public function authenticate(Request $request, bool $allowPublic): ?array
    {
        [$id, $secret] = $this->credentials($request);

        if ($id === null) {
            return null;
        }

        $client = Passport::client()->newQuery()->find($id);

        if ($client === null || $client->getAttribute('revoked')) {
            return null;
        }

        if (! $client->confidential()) {
            return $allowPublic && $secret === null ? ['id' => $id, 'confidential' => false] : null;
        }

        return $secret !== null && $this->bridge->validateClient($id, $secret, null) ? ['id' => $id, 'confidential' => true] : null;
    }

    /**
     * @return array{0: string|null, 1: string|null}
     */
    private function credentials(Request $request): array
    {
        $header = (string) $request->headers->get('Authorization', '');

        if (preg_match('/^Basic\s+(.+)$/i', $header, $match) === 1) {
            $decoded = base64_decode($match[1], true);

            if (is_string($decoded) && str_contains($decoded, ':')) {
                [$id, $secret] = explode(':', $decoded, 2);

                return [urldecode($id), urldecode($secret)];
            }

            return [null, null];
        }

        $id = $request->input('client_id');
        $secret = $request->input('client_secret');

        return [is_string($id) && $id !== '' ? $id : null, is_string($secret) && $secret !== '' ? $secret : null];
    }

    private function summary(Client $client, ?OAuthClientModel $profile): OAuthClientSummary
    {
        $created = $client->getAttribute('created_at');

        return new OAuthClientSummary(
            id: (string) $client->getKey(),
            name: (string) $client->getAttribute('name'),
            redirectUris: array_values(array_filter((array) $client->redirect_uris, is_string(...))),
            grantTypes: array_values(array_filter((array) $client->grant_types, is_string(...))),
            confidential: $client->confidential(),
            revoked: (bool) $client->getAttribute('revoked'),
            profile: $profile,
            createdAt: $created instanceof DateTimeInterface ? CarbonImmutable::instance($created) : null,
        );
    }
}
