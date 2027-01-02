<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Passport;

use Closure;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\Factory as Http;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use Ramsey\Uuid\Uuid;
use RefactorCircus\Guardian\Domains\OAuth\Actions\AdoptOAuthClientAction;
use RefactorCircus\Guardian\Domains\OAuth\Data\AdoptOAuthClientData;
use RefactorCircus\Guardian\Domains\OAuth\Enums\ClientRegistration;
use RefactorCircus\Guardian\Domains\OAuth\Support\PublicHosts;
use RefactorCircus\Guardian\Domains\OAuth\Support\RedirectUris;
use RefactorCircus\Keystone\Packages\PackageRegistry;
use ReflectionClassConstant;
use Throwable;

/**
 * OAuth Client ID Metadata Documents (draft-ietf-oauth-client-id-metadata-
 * document-00, as the MCP 2025-11-25 authorization spec asks): a client
 * whose id is an HTTPS URL is described by the JSON document at that URL.
 * Plugged into Passport 13's `Passport::resolveClientsUsing()`, which
 * persists the client under a UUID derived from the URL once it is used.
 *
 * Off unless `guardian.oauth.client_metadata_documents.enabled`. The fetch
 * is SSRF-guarded (§6): HTTPS only, a host on `allowed_hosts` when that
 * list is not empty, every address it resolves to public, no redirects, a
 * 5 s timeout and a 5 KB cap. Documents are cached for their `max-age`,
 * clamped to 5 minutes – 24 hours. The document's `client_id` must equal the
 * URL; it needs `client_name` and `redirect_uris`, and only public clients
 * (`token_endpoint_auth_method: none`) are accepted. Each client gets a
 * Guardian profile with `registration.default_scopes`.
 */
final class ClientMetadataDocuments
{
    private const int MAX_BYTES = 5120;

    /**
     * @var (Closure(string, ?Client): ?Client)|null
     */
    private ?Closure $resolver = null;

    public function __construct(
        private readonly Repository $config,
        private readonly Http $http,
        private readonly Cache $cache,
        private readonly PublicHosts $hosts,
    ) {}

    public function enabled(): bool
    {
        return app(PackageRegistry::class)->get('guardian')->active('oauth-client-documents');
    }

    /**
     * @return Closure(string, ?Client): ?Client
     */
    public function resolver(): Closure
    {
        return $this->resolver ??= fn (string $id, ?Client $stored): ?Client => $this->resolve($id, $stored);
    }

    public function owns(Closure $resolver): bool
    {
        return $resolver === $this->resolver;
    }

    public function resolve(string $id, ?Client $stored): ?Client
    {
        $document = $this->document($id);

        if ($document === null) {
            return null;
        }

        $this->profile($id);

        $client = $stored ?? Passport::client();
        $client->forceFill(['name' => $document['client_name'], 'redirect_uris' => $document['redirect_uris']]);

        if ($client->exists && $client->isDirty()) {
            $client->save();
        }

        return $client;
    }

    /**
     * The Passport key a metadata-document client is stored under.
     */
    public static function clientKey(string $url): string
    {
        $namespace = (string) (new ReflectionClassConstant(ClientRepository::class, 'RESOLVED_NAMESPACE'))->getValue();

        return Uuid::uuid5($namespace, $url)->toString();
    }

    /**
     * Whether a client id is a URL this server would fetch.
     */
    public function isDocumentUrl(string $url): bool
    {
        $parts = parse_url($url);

        if ($parts === false || ($parts['scheme'] ?? null) !== 'https' || ! isset($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
            return false;
        }

        if (trim($parts['path'] ?? '', '/') === '') {
            return false;
        }

        return $this->hostAllowed(strtolower($parts['host']));
    }

    /**
     * @return array{client_id: string, client_name: string, redirect_uris: list<string>}|null
     */
    private function document(string $url): ?array
    {
        if (! $this->enabled() || ! $this->isDocumentUrl($url)) {
            return null;
        }

        $key = 'guardian:client-metadata:'.hash('sha256', $url);
        $cached = $this->cache->get($key);

        if (is_array($cached)) {
            /** @var array{client_id: string, client_name: string, redirect_uris: list<string>} */
            return $cached;
        }

        [$document, $seconds] = $this->fetch($url);

        if ($document === null) {
            return null;
        }

        $this->cache->put($key, $document, $seconds);

        return $document;
    }

    /**
     * @return array{0: array{client_id: string, client_name: string, redirect_uris: list<string>}|null, 1: int}
     */
    private function fetch(string $url): array
    {
        $host = (string) parse_url($url, PHP_URL_HOST);

        $options = ['allow_redirects' => false];

        if ($this->config->get('guardian.oauth.client_metadata_documents.allow_private_hosts') !== true) {
            $addresses = $this->hosts->addresses($host);

            if ($addresses === null) {
                return [null, 0];
            }

            // Connect to the address just checked, not a second DNS answer.
            $address = str_contains($addresses[0], ':') ? '['.$addresses[0].']' : $addresses[0];
            $options['curl'] = [CURLOPT_RESOLVE => [$host.':443:'.$address]];
        }

        try {
            $response = $this->http->withOptions($options)->timeout(5)->accept('application/json')->get($url);
        } catch (Throwable) {
            return [null, 0];
        }

        if ($response->status() !== 200 || strlen($response->body()) > self::MAX_BYTES) {
            return [null, 0];
        }

        $document = json_decode($response->body(), true);

        return [is_array($document) ? $this->validate($url, $document) : null, $this->seconds($response->header('Cache-Control'))];
    }

    /**
     * @param  array<mixed>  $document
     * @return array{client_id: string, client_name: string, redirect_uris: list<string>}|null
     */
    private function validate(string $url, array $document): ?array
    {
        $redirects = $document['redirect_uris'] ?? null;
        $method = $document['token_endpoint_auth_method'] ?? 'none';
        $grants = $document['grant_types'] ?? ['authorization_code'];

        if (($document['client_id'] ?? null) !== $url
            || ! is_string($document['client_name'] ?? null) || trim($document['client_name']) === ''
            || ! is_array($redirects) || $redirects === [] || count($redirects) > 10
            || $method !== 'none'
            || ! is_array($grants) || array_diff($grants, ['authorization_code', 'refresh_token']) !== []) {
            return null;
        }

        foreach ($redirects as $redirect) {
            if (! is_string($redirect) || ! RedirectUris::isAcceptable($redirect, [], true)) {
                return null;
            }
        }

        return ['client_id' => $url, 'client_name' => mb_substr(trim($document['client_name']), 0, 255), 'redirect_uris' => array_values($redirects)];
    }

    private function seconds(string $cacheControl): int
    {
        $seconds = preg_match('/max-age=(\d+)/i', $cacheControl, $match) === 1 ? (int) $match[1] : 3600;

        return max(300, min(86400, $seconds));
    }

    private function hostAllowed(string $host): bool
    {
        $allowed = $this->config->get('guardian.oauth.client_metadata_documents.allowed_hosts');
        $allowed = array_values(array_filter(is_array($allowed) ? $allowed : [], is_string(...)));

        if ($allowed === []) {
            return true;
        }

        foreach ($allowed as $pattern) {
            $pattern = strtolower($pattern);

            if ($host === $pattern || (str_starts_with($pattern, '*.') && str_ends_with($host, substr($pattern, 1)))) {
                return true;
            }
        }

        return false;
    }

    /**
     * The client's Guardian profile, made on first sight with the
     * registration defaults.
     */
    private function profile(string $url): void
    {
        app(AdoptOAuthClientAction::class)->execute(new AdoptOAuthClientData(
            client: self::clientKey($url),
            scopes: null,
            registration: ClientRegistration::MetadataDocument,
            metadataDocumentUrl: $url,
        ));
    }
}
