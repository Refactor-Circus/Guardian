<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Passport;

use Illuminate\Support\Facades\Event;
use Laravel\Passport\Bridge\AccessToken;
use Laravel\Passport\Events\AccessTokenCreated;
use Laravel\Passport\Passport;
use RefactorCircus\Guardian\Domains\OAuth\Services\ScopeCatalog;

/**
 * Passport's static switches Guardian sets while its authorization server
 * is on, and puts back while it is off: the RFC 9068 access-token entity,
 * the scope catalog merged into `Passport::tokensCan()` (the host's own
 * scopes kept), the Client ID Metadata Document resolver, and the
 * `oauth.token_issued` listener.
 */
final class PassportAdapter
{
    public function __construct(
        private readonly ScopeCatalog $catalog,
        private readonly ClientMetadataDocuments $documents,
    ) {}

    public function install(): void
    {
        Passport::useAccessTokenEntity(GuardianAccessToken::class);
        $this->mergeScopes();

        // Installed while the server is on; it answers only while
        // `client_metadata_documents.enabled` is (read per request).
        Passport::$clientResolver = $this->documents->resolver();
        Event::listen(AccessTokenCreated::class, RecordIssuedToken::class);
    }

    public function uninstall(): void
    {
        if (Passport::$accessTokenEntity === GuardianAccessToken::class) {
            Passport::useAccessTokenEntity(AccessToken::class);
        }

        if (Passport::$clientResolver !== null && $this->documents->owns(Passport::$clientResolver)) {
            Passport::$clientResolver = null;
        }
    }

    public function mergeScopes(): void
    {
        Passport::tokensCan([...Passport::$scopes, ...$this->catalog->all()]);
    }
}
