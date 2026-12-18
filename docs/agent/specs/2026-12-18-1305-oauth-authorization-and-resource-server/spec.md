# OAuth authorization and resource server

## Goal

Give every suite host a standards-conformant OAuth layer: an engine-agnostic resource server that any package's endpoints (MCP servers first) sit behind, and, over Passport, an authorization server that speaks OAuth 2.1 with RFC 8414, 8707, 9068, 9207, 7009, 7662, 7591 and Client ID Metadata Documents, with scoped client policy and user-visible grant management. Decisions are in `shape.md` (B-rows binding, S-rows decided during build, pending owner review).

## Spike result (task 1.1)

**RFC 8707 on Passport 13.14 / league 9.5 works without forking.** Proven by `tests/Modes/OAuth/ResourceIndicatorSpikeTest.php`: `resource` sent to `/oauth/authorize`, carried through Passport's consent screen, checked and narrowed at `/oauth/token`, stamped into an RFC 9068 `aud`, and kept on refresh.

How:

- Grant subclasses (`GuardianAuthCodeGrant`, `GuardianRefreshTokenGrant`, `GuardianClientCredentialsGrant`) override only public or protected league methods: `validateAuthorizationRequest`, `completeAuthorizationRequest`, `respondToAccessTokenRequest`, `issueAuthCode`, `issueAccessToken`, `validateOldRefreshToken`, `makeRedirectUri`, and use `CryptTrait::decrypt()` to read the code and refresh-token payloads. The private `validateAuthorizationCode()` and `convertToJWT()` are never touched.
- `Passport::useAccessTokenEntity(GuardianAccessToken::class)` overrides the public `toString()` (league's JWT builder is a private trait method) and keeps its own copy of the key via `setPrivateKey()`.
- Passport's `AuthorizationServer` and `ResourceServer` singletons are rebuilt through container extenders (read at resolution, so provider order does not matter).

Findings that shaped the design:

1. **The session allow-list.** Passport unserialises the pending authorization request with `allowed_classes` limited to league's `AuthorizationRequest` and its own bridge classes (`RetrievesAuthRequestFromSession`), so a subclass carrying `resources` comes back as `__PHP_Incomplete_Class` on the consent path. Resources are instead held in Guardian's `oauth_token_resources` table under a key derived from the client id and the request's S256 code challenge, which is mandatory and unique per request.
2. **`aud[0]` is the client for league.** `BearerTokenValidator` sets `oauth_client_id` from `aud[0]`, so a resource in `aud` would break Passport's guard. Guardian binds `ResourceServer` with `GuardianBearerTokenValidator`, which reads RFC 9068's `client_id` claim (falling back to `aud[0]` for older tokens).
3. **Repeated `resource` parameters.** PHP keeps only the last value of a repeated query or form key, so Guardian reads the raw query string and body for every `resource`.
4. **The encrypted code payload stays league's.** Resources are not added to it. They are bound by auth-code id and access-token id in the side table, which a refresh, a revocation or an introspection then reads.

Alternatives, had it failed: a forked `AuthCodeGrant` (rejected by B1), or a resource-specific token exchange (RFC 8693) after issue.

## Acceptance criteria

Resource server (engine-agnostic):

1. `ProtectedResources` lists Guardian's JSON API (`guardian-api`) and web MCP server (`guardian-mcp`) while each is on, every entry of `guardian.resource_server.resources`, and every resource registered with `Guardian::protectResource()`. A configured entry without a string `uri` fails loud.
2. `GET /.well-known/oauth-protected-resource/{path}` answers the RFC 9728 §2 document of the resource whose URI path is `{path}` (`resource`, `authorization_servers`, `scopes_supported` when set, `bearer_methods_supported: ["header"]`, `resource_name`). It is public, sent with CORS `*`, and answers 404 for an unknown path. The root path serves the root resource. The routes are absent while `guardian.resource_server.enabled` is off.
3. `guardian.resource[:{key}[,{scope}...]]` answers 401 with `WWW-Authenticate: Bearer resource_metadata="<metadata URL>"` and no error when there is no bearer token (RFC 6750 §3.1, RFC 9728 §5.1). Without a key it finds the resource by the longest covering path.
4. It answers 401 `invalid_token` for a malformed, wrongly signed, expired, revoked or non-`at+jwt` token, for an issuer the resource does not trust, and for a token whose `aud` does not name the resource.
5. It answers 403 `insufficient_scope` with `scope="<required scopes>"` and `resource_metadata` when a listed scope is missing (MCP 2025-11-25 step-up).
6. On success it puts `AccessTokenClaims` on the request as `guardian.access_token` and calls the next middleware.
7. The `jwt` verifier accepts RS256/RS384/RS512/ES256/ES384 signatures against the configured JWKS (`jwt.jwks_uri`, cached), or against Guardian's own Passport key while the authorization server is on. It refuses `none` and HMAC. It honours `jwt.leeway_seconds` and checks revocation against Passport's table for Guardian's own tokens.
8. The `introspection` verifier asks an RFC 7662 endpoint with client credentials, refuses `active: false`, and caches active answers by token hash for at most `introspection.cache_seconds` and never past `exp`. `verifier` may also name a class implementing `AccessTokenVerifier`; anything else fails loud.

Authorization server (Passport adapter, while `guardian.oauth.enabled`):

9. With `guardian.oauth.enabled` off (the default), Passport's `AuthorizationServer`, `ResourceServer` and access-token entity are Passport's own and none of Guardian's protocol routes exist.
10. `GET /.well-known/oauth-authorization-server` (and with the issuer's path inserted) answers RFC 8414 metadata: `issuer`; the `authorization`, `token`, `revocation`, `introspection` and `jwks_uri` endpoints; `registration_endpoint` only while registration is on; `scopes_supported` from the scope catalog; `response_types_supported: ["code"]`; `grant_types_supported` without `implicit` or `password`; `code_challenge_methods_supported: ["S256"]`; `token_endpoint_auth_methods_supported`; `authorization_response_iss_parameter_supported: true`; `client_id_metadata_document_supported` while CIMD is on.
11. `GET {prefix}/jwks` answers the public signing key as an RFC 7517 JWK set whose `kid` is the RFC 7638 thumbprint the tokens carry.
12. The scope catalog is `guardian.oauth.scopes`, plus scopes registered with `Guardian::oauthScopes()`, plus every Keystone ability while `scopes_from_abilities` is on. It is merged into `Passport::tokensCan()` with the host's own scopes kept.
13. `/oauth/authorize` without a code challenge, or with a method other than `S256`, is refused with `invalid_request`, for public and confidential clients alike.
14. Implicit and password grants are refused even when Passport enables them.
15. A `resource` at `/oauth/authorize` that is not an absolute URI, has a fragment, or names no registered resource (while `allow_unregistered` is off) is refused with `invalid_target` on the redirect. With `resource_indicators.required` on, a missing `resource` is refused the same way.
16. The resources approved at `/authorize` are bound to the code. At `/oauth/token` a `resource` outside them is `invalid_target`. The token's `aud` is the requested subset, or all granted resources when none is requested, or `tokens.default_audience` (APP_URL) when none was ever asked.
17. A refresh keeps the old token's resources and accepts a narrower `resource`; a wider one is `invalid_target`.
18. Client credentials tokens carry the `resource` they ask for as `aud`.
19. Access tokens are RFC 9068 JWTs: `typ: at+jwt`, `kid`, and integer `iat`/`nbf`/`exp`, plus `iss`, `aud`, `sub`, `client_id`, `jti`, `scope` (space-separated) and `scopes` (array). Passport's `auth:api` guard still authenticates them and resolves the right client.
20. Every authorization response Guardian's grant builds (the code redirect, a denial, and errors that redirect) carries `iss` = the issuer (RFC 9207).
21. Refresh tokens rotate. Presenting a rotated (revoked) refresh token answers `invalid_grant`, revokes every access and refresh token of that user and client, revokes the grant, and records `oauth.refresh_token_reused`.
22. Granted scopes never exceed the client's Guardian profile. A client with no profile gets `clients.unprofiled_scopes`: a list narrows it, and `null` keeps Passport's rule. A revoked profile is granted no scope.
23. `POST {prefix}/revoke` (RFC 7009) revokes an access token (by its JWT `jti`) or a refresh token for the authenticated client. A confidential client authenticates with `client_secret_basic` or `client_secret_post`; a public client sends `client_id` alone. Revoking a refresh token revokes its access token. A token that is unknown, invalid or belongs to another client still answers 200, and bad client credentials answer 401 `invalid_client`.
24. `POST {prefix}/introspect` (RFC 7662) answers `{active: false}` for an unknown, revoked or expired token. For a live token it answers `active`, `scope`, `client_id`, `sub`, `aud`, `iss`, `exp`, `iat`, `jti` and `token_type`. Only a confidential client whose profile has `can_introspect` may call it; others get 401 `invalid_client`.
25. `POST {prefix}/register` (RFC 7591) exists only while `registration.enabled`. It is throttled per IP by `registration.per_minute`. It refuses a missing or wrong initial access token when `registration.initial_access_token` is set.
26. Registration accepts redirect URIs that are HTTPS on a `redirect_hosts` entry (`*.example.com` allowed), `http` loopback, or a `custom_schemes` scheme. Anything else, and a `*` entry in `redirect_hosts`, is `invalid_redirect_uri` (400).
27. A registered client gets a profile whose scopes are the requested scopes within `allowed_scopes`, or `default_scopes` when it asks none. The list is never null. Asking only for scopes outside `allowed_scopes` is `invalid_client_metadata`.
28. Registration answers 201 with `client_id`, `client_id_issued_at`, `client_name`, `redirect_uris`, `grant_types`, `response_types`, `token_endpoint_auth_method` and `scope`. A confidential client (only while `registration.confidential` is on) also gets `client_secret` and `client_secret_expires_at: 0`. It records `oauth.client_registered`.
29. With `client_metadata_documents.enabled`, an HTTPS `client_id` with a path is resolved by fetching its JSON document. The fetch refuses redirects, private and reserved addresses, bodies over 5 KB, and hosts off `allowed_hosts` when that list is set. The document must have `client_id` equal to the URL, `client_name`, valid `redirect_uris` and auth method `none`. Such a client gets a profile with `registration.default_scopes`; the authorization flow then completes against the document's redirect URIs. While it is off, URL client ids are unknown clients.
30. Approving at `/authorize`, explicitly or because consent was granted before, records or updates a grant (user, client, scopes and resources merged, first and last approved) and records `oauth.grant_approved`.

Grant and client management (HTTP and MCP, Keen-audited):

31. A signed-in user lists their live grants (`GET {routes.prefix}/oauth/grants`, `list-oauth-grants-tool`) with client name, scopes, resources and dates, and revokes one (`DELETE .../oauth/grants/{grant}`, `revoke-oauth-grant-tool`). Revoking revokes every token of that user and client and records `oauth.grant_revoked`. Another user's grant is 404.
32. With `guardian.oauth.manage`, staff list a user's grants (`GET .../users/{user}/oauth-grants`, `list-user-oauth-grants-tool`) and revoke them all (`DELETE .../users/{user}/oauth-grants`, `revoke-user-oauth-grants-tool`). Without it, 403.
33. With `guardian.oauth.manage`, staff list clients with their profiles (`GET .../oauth/clients`, `list-oauth-clients-tool`).
34. Staff create a client (`POST .../oauth/clients`, HTTP only): name, redirect URIs, confidential flag and scopes within the catalog. The secret is answered once, and a profile is made.
35. Staff update a client's name, redirect URIs, scopes and `can_introspect` (`PATCH .../oauth/clients/{client}`, `update-oauth-client-tool`).
36. Staff adopt an existing Passport client by giving it a profile with explicit scopes (`POST .../oauth/clients/{client}/adopt`, `adopt-oauth-client-tool`).
37. Staff revoke a client (`DELETE .../oauth/clients/{client}`, `revoke-oauth-client-tool`). This revokes Passport's client, its tokens and grants, marks the profile revoked, and records `oauth.client_revoked`.
38. Every new action has a starting and a finished event and writes in a transaction. Keen audits them as package `guardian`. The parity exceptions are exactly those in S17.
39. `guardian.oauth.manage` is defined, granted to no built-in role, and named in the README.

Package:

40. The arch suite still passes with only `Domains\OAuth\Passport` and `Token\Drivers\PassportTokenDriver` naming `Laravel\Passport` and `League\OAuth2\Server`, and with the two new domains Roster-free.
41. The migration creates `oauth_clients`, `oauth_grants` and `oauth_token_resources` through `Tables`. It publishes with `guardian-migrations` and is flagged in the CHANGELOG.
42. `openapi.json`, the TypeScript client and `dist/atrium` are regenerated. The Atrium module has an "OAuth clients" screen (list, revoke) and a "Connected apps" list on the user's security page.
43. The README documents both halves, the laravel/mcp precedence rule (`Mcp::oauthRoutes(registration: false)` or not called), the config, and the secret-facing defaults. `composer test` is green.

## Design

### Domains

- `Domains\ResourceServer`: `Support\ProtectedResource` (value object, fluent), `Support\ResourceUri`, `Support\AccessTokenClaims`, `Support\BearerChallenge`, `Support\Jwk`, `Services\ProtectedResources` (singleton registry), `Services\JwksSigningKeys`, `Services\NoRevokedAccessTokens`, `Contracts\{AccessTokenVerifier, SigningKeys, RevokedAccessTokens}`, `Verifiers\{JwtAccessTokenVerifier, IntrospectionAccessTokenVerifier}`, `Http\Middleware\RequireAccessToken` (`guardian.resource`), the metadata request and controller, and `routes.php` (well-known, root level).
- `Domains\OAuth`:
  - Models: `OAuthClientModel` (profile) and `OAuthGrantModel`, with lifecycle events and policies.
  - Enums: `ClientRegistration`.
  - Services: `ScopeCatalog`, `ClientScopes`, `GrantLedger` (the flow's callback into actions and the security log), `OAuthLog`.
  - Support: `RedirectUris`, `PublicHosts`, `ClientAuthentication` (RFC 6749 §2.3 client authentication for revoke and introspect).
  - Actions, Data and Events as listed in the criteria.
  - HTTP: client, grant and protocol controllers and requests.
  - MCP: requests and tools.
  - `Passport\*`: the adapter. Only this namespace names Passport and league.

### Data

- `guardian_oauth_clients`: `client_id` unique, `scopes` json non-null, `registration_method`, `can_introspect`, `client_uri`, `logo_uri`, `metadata_document_url`, `revoked_at`.
- `guardian_oauth_grants`: unique (`user_id`, `client_id`), `scopes` and `resources` json, `first_approved_at`, `last_approved_at`, `revoked_at`.
- `guardian_oauth_token_resources`: (`token_type`, `token_id`) unique, `resources` json, `expires_at`. Types: `authorization` (pending, keyed by client and challenge hash), `auth_code` (dropped on exchange), `access_token`.

### Routes

- Root: `/.well-known/oauth-protected-resource[/{path}]` (resource server) and `/.well-known/oauth-authorization-server[/{path}]`, named `guardian.protocol.*`. They are registered from Guardian's provider, before the host's route files.
- `{guardian.oauth.prefix}` (`oauth`): `jwks` (GET), `register`, `revoke` and `introspect` (POST), named `guardian.protocol.*`, beside Passport's `oauth/token` and `oauth/authorize`.
- API (`guardian.routes.prefix`, `auth:api`): `oauth/clients`, `oauth/clients/{client}`, `oauth/clients/{client}/adopt`, `oauth/grants`, `oauth/grants/{grant}`, `users/{user}/oauth-grants`.

### Public API

`Guardian::protectResource(ProtectedResource)`, `Guardian::oauthScopes(array)` and `Guardian::resources()`, with the facade docblock updated.

### Errors

Protocol endpoints answer OAuth error bodies (`error`, `error_description`) with the status the RFCs give. The management API keeps Guardian's JSON validation errors. `InvalidAccessTokenException` and `ProtectedResourceException` extend `GuardianException`.

### Departures from standards

Recorded in `docs/agent/standards-feedback.md` as they occur:

- Protocol endpoints answer RFC error bodies instead of `ValidationException` (actions/domain-guards).
- Read and protocol actions dispatch event pairs (actions/actions-events, the existing row).
- The side table is written through the query builder from the adapter, not through a model (models/models): it is engine plumbing with no policy-worthy record.

## Out of scope

- OpenID Connect (ID tokens, `/.well-known/openid-configuration`, userinfo).
- DPoP / mTLS sender-constrained tokens (RFC 9449 / 8705).
- `private_key_jwt` client authentication, so CIMD clients are public only.
- Pushed authorization requests (RFC 9126).
- Token exchange (RFC 8693).
- A consent screen UI: hosts keep Passport's `authorizationView`.
- The host app's wiring (follow-ups in the report).
- Changes to laravel/mcp or Passport.

## Risks and open questions

- Owner review of S2 (opt-in), S9 (abilities as scopes off by default), S10 (`unprofiled_scopes` null default for legacy clients) and S11 (registration off, public only).
- The grant subclasses rely on league's protected method signatures (9.5). A league minor that changes them would fail the Modes/OAuth suite, not silently.
- Under Octane the grants are long-lived singletons. Per-request state (`audience`, `approving`) is set and cleared within one call (try/finally).
- Side-table rows for expired tokens are not pruned automatically. `ResourceBindings::prune()` exists; scheduling it is a host follow-up.

## As built

- Protocol routes are `guardian.protocol.*` (S19). The management API and MCP tools are on whatever `guardian.oauth.enabled` says (S20); `register` exists while the server is on and answers 404 while `registration.enabled` is off.
- `RegenerateOAuthClientSecretAction` (S17) was not built (S21).
- Atrium: the "Connected apps" card on `/guardian/security` and the `guardian.oauth-clients` screen ship; Atrium's own integration fixture does not list the new screen yet, so `atrium/test/integration.test.ts` names it in `AWAITING_FIXTURE` until Atrium regenerates it.
- `OAuthGrantResource.client_name` is typed `unknown` in the generated TypeScript schema (Scramble cannot infer it from the attribute); the Atrium card checks its type.

