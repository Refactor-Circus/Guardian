# OAuth authorization and resource server — Shaping Notes

Brief: the suite's product owner (via the orchestrating agent, 2026-12-18). No ticket. Shaped without questions to the owner: the brief's decisions are binding (B-rows); every other choice takes the industry-standard option and is marked "decided during build, pending owner review" (S-rows).

## Scope

Guardian becomes the suite's OAuth layer, in two halves, without replacing Passport (laravel/passport ^13, league/oauth2-server 9.5), which stays the authorization-server engine.

1. **Resource server** (engine-agnostic, `Domains\ResourceServer`): a registry of protected resources (Guardian's MCP server, API prefixes, and any package or host that registers its own) with RFC 9728 metadata per resource at `/.well-known/oauth-protected-resource[/{path}]`; the `guardian.resource` middleware validating bearer tokens (signature, expiry, issuer, audience = the resource, scopes) through a verifier contract with a local JWT/JWKS driver and an RFC 7662 introspection driver, answering 401/403 with `WWW-Authenticate: Bearer resource_metadata=...` (RFC 9728 §5, RFC 6750 §3).
2. **Authorization server** (Passport adapter, `Domains\OAuth`):
   - RFC 8414 metadata built from a scope catalog (registered Keystone abilities, package scopes, config), replacing laravel/mcp's `mcp:use`-only document; JWKS for the signing key.
   - RFC 8707 resource indicators at `/authorize`, `/token` and refresh, stamped into `aud`. A spike proves this on Passport 13 first.
   - RFC 9068 JWT access-token profile; RFC 9207 `iss` on authorization responses.
   - RFC 7009 revocation and RFC 7662 introspection endpoints.
   - OAuth 2.1 / RFC 9700: PKCE S256 for every authorization-code request, no implicit or password grant, exact redirect matching, refresh-token rotation with reuse detection.
   - Client registration policy replacing laravel/mcp's open DCR: an RFC 7591 endpoint with default scopes (never null), allow-listed redirect hosts (no `*`), a rate limit, an optional initial access token; MCP Client ID Metadata Documents.
   - Grant management: users list and revoke their connected apps; staff manage clients over HTTP, MCP and Atrium; consent recorded as a grant; security events and Keen audit for issue, revoke and register.

One package: everything is Guardian's. Host wiring (the host app) is listed as follow-ups, not planned here.

## Decisions

Binding, from the brief:

- B1. Passport stays the engine; Guardian layers the missing standards on top, without forking Passport or league/oauth2-server.
- B2. Two halves: an engine-agnostic resource server and a Passport-adapter authorization server. The resource server must work against an external authorization server (JWKS or introspection).
- B3. The RFC list above, as written in Scope.
- B4. Guardian's well-known routes take precedence over laravel/mcp's `Mcp::oauthRoutes()`, or hosts stop calling it; documented.
- B5. First task is a spike proving RFC 8707 on Passport 13 without forking (grant subclasses, `Passport::useAccessTokenEntity()`); the result is recorded in the spec, and if impossible the gap and alternatives are documented and the rest continues.
- B6. A null client scope list never means "all scopes".
- B7. Keep changes to `config/guardian.php` and the domain provider list minimal and additive (a parallel spec, action approvals, edits both).

Decided during build, pending owner review:

- S1. Two new domains: `Domains\ResourceServer` and `Domains\OAuth`. Only `Domains\OAuth\Passport\*` (the adapter) and the existing `Token\Drivers\PassportTokenDriver` may name `Laravel\Passport` or `League\OAuth2\Server`; the arch rule widens by that one namespace.
- S2. The authorization-server layer is opt-in: `guardian.oauth.enabled` defaults to `false` (a 3.x minor must not change how an installed Passport issues tokens). The resource-server half (registry, metadata, middleware alias) is always available; its metadata routes are on while `guardian.resource_server.enabled` is on (default `true`), because metadata is read-only and safe.
- S3. When enabled, Guardian rebuilds Passport's `AuthorizationServer` singleton with only the OAuth 2.1 grants: authorization code (S256 PKCE required, `plain` refused, for every client), refresh token, client credentials, and device code while Passport registers its route. Implicit and password are never enabled, whatever `Passport::enableImplicitGrant()` says; booting with them enabled logs nothing and changes nothing else.
- S4. Access tokens follow RFC 9068 through a Guardian access-token entity registered with `Passport::useAccessTokenEntity()`: header `typ: at+jwt`; claims `iss`, `exp`, `iat`, `nbf`, `jti`, `sub`, `client_id`, `aud`, `scope` (space-separated), plus league's `scopes` array so Passport's guard keeps working. `aud` is the granted resource indicator(s), or `guardian.oauth.tokens.default_audience` (default the app URL) when none was asked for (RFC 9068 §3).
- S5. Because league maps `aud[0]` to the client (`BearerTokenValidator`), Guardian binds Passport's `ResourceServer` with a validator subclass that reads the client from `client_id`, falling back to `aud[0]` for tokens issued before the upgrade.
- S6. Resource indicators: every `resource` value must be an absolute URI without a fragment (RFC 8707 §2) and, unless `guardian.oauth.resource_indicators.allow_unregistered` is on, a registered protected resource; otherwise `invalid_target`. At `/token` and refresh a `resource` must be one already granted (downscoping only). Bindings live in a Guardian side table keyed by auth-code and access-token id, not in Passport's tables. `resource_indicators.required` (default `false`) makes `resource` mandatory at `/authorize`.
- S7. Refresh-token reuse: a refresh token presented after rotation revoked it revokes every access and refresh token of that user and client, revokes the grant, records `oauth.refresh_token_reused`, and answers `invalid_grant` (RFC 9700 §4.14.2). Rotation itself is Passport's (`$revokeRefreshTokenAfterUse`), kept on.
- S8. RFC 9207: `iss` is added to every authorization response, success or error, that Guardian's grant builds; metadata says `authorization_response_iss_parameter_supported: true`.
- S9. Scope catalog: scopes declared in `guardian.oauth.scopes` (id => description) plus those packages add with `Guardian::oauthScopes()`, plus every Keystone ability while `guardian.oauth.scopes_from_abilities` is on (default `false`: abilities are fine-grained and a consent screen listing all of them is noise). The catalog is merged into `Passport::tokensCan()` (the host's own Passport scopes kept) and is `scopes_supported` in metadata.
- S10. Client policy: Guardian keeps a profile per client (`guardian_oauth_clients`: allowed scopes as a non-null list, registration method, introspection permission, metadata). Guardian's scope repository narrows every token to the profile's scopes. A client with no profile (made before Guardian, or by `passport:client`) gets `guardian.oauth.clients.unprofiled_scopes`: default `null` keeps Passport's behaviour for those legacy clients only, so existing installs do not break; the host app sets `[]`. Clients Guardian registers (DCR, CIMD, staff) always have a profile.
- S11. Dynamic client registration (RFC 7591) at `POST {oauth prefix}/register`, off by default (`guardian.oauth.registration.enabled`): public clients only (`token_endpoint_auth_method: none`) unless `registration.confidential` is on; grant types `authorization_code` and `refresh_token`; redirect URIs exact, HTTPS (or `http` loopback per RFC 8252 §7.3, or a configured custom scheme), host on `registration.redirect_hosts` (empty means loopback only; a `*` entry is refused when the config is read); scopes = requested ∩ `registration.allowed_scopes`, or `registration.default_scopes` when none asked, never null; throttled (`registration.per_minute`, default 10, per IP); optional initial access token (`registration.initial_access_token`, compared as a hash).
- S12. Client ID Metadata Documents (draft-ietf-oauth-client-id-metadata-document-00, MCP 2025-11-25): off by default (`guardian.oauth.client_metadata_documents.enabled`), implemented on Passport 13's `Passport::resolveClientsUsing()`. HTTPS URL with a path; fetched without redirects, 5 s timeout, 5 KB cap; hosts on `allowed_hosts` (empty = any public host); private, loopback and reserved addresses refused (SSRF); cached per `Cache-Control` max-age clamped to 5 min – 24 h; `client_id` must equal the URL; `client_name` and `redirect_uris` required; only `none` auth. Such clients get a profile on first use with `registration.default_scopes`.
- S13. Revocation (RFC 7009) and introspection (RFC 7662) at `POST {oauth prefix}/revoke` and `/introspect`, client-authenticated (`client_secret_basic` or `client_secret_post`; public clients may revoke their own tokens with `client_id` alone, per RFC 7009 §2.1). Introspection needs a confidential client whose profile allows it (`can_introspect`, set by staff). Revoking a refresh token revokes its access token; revoking an unknown or foreign token still answers 200 (RFC 7009 §2.2).
- S14. Grants: the consent record is a Guardian grant (user × client: scopes, resources, first and last approved), written when the user approves (or Passport skips the prompt for an already-granted scope set). Revoking a grant revokes every token of that user and client. Users list and revoke their own; `guardian.oauth.manage` lists and revokes anyone's. Revoking a client revokes its tokens and grants.
- S15. One new ability, `guardian.oauth.manage` ("Manage OAuth clients and users' connected apps"), granted to no built-in role, like `guardian.tokens.manage`.
- S16. Security events: `oauth.client_registered`, `oauth.client_updated`, `oauth.client_revoked`, `oauth.grant_approved`, `oauth.grant_revoked`, `oauth.token_issued`, `oauth.token_revoked`, `oauth.refresh_token_reused`. Keen audits the actions' finished events as for every other Guardian action.
- S17. Parity exceptions: the protocol endpoints (`RegisterOAuthClientAction`, `RevokeOAuthTokenAction`, `IntrospectOAuthTokenAction`) are HTTP-only, spoken by OAuth clients, not agents; `CreateOAuthClientAction` and `RegenerateOAuthClientSecretAction` answer a client secret, so they are HTTP-only like `IssueTokenAction` (D-021); `RecordOAuthGrantAction` is written only by the authorization flow.
- S18. laravel/mcp: Guardian registers `/.well-known/oauth-protected-resource`, `/.well-known/oauth-protected-resource/{path}` and `/.well-known/oauth-authorization-server[/{path}]` from its provider, before the host's `routes/ai.php`, so `Mcp::oauthRoutes()` skips its exact routes and Guardian's path routes match first. `POST oauth/register` would be overwritten by laravel/mcp's (same method and URI), so hosts must call `Mcp::oauthRoutes(registration: false)` or not call it at all; the README says so.

## Context

- Why: the host app (the rewrite of the legacy app onto the suite) has clients registered with `scopes = null` (Passport reads that as every scope) and `mcp.redirect_domains = ['*']` (`<host-app>/docs/agent/product/parity/README.md`, "OAuth hardening: register override, consent middleware, `oauth/revoke`"); UCP needs RFC 7009, 8414, 9068, 9728 and 8707 (`new-packages/ucp/shape.md`).
- Engine facts read from vendor (Passport 13.14, league 9.5, laravel/mcp 1.4): see references.md. Spike hypothesis: the `AuthCodeGrant` / `RefreshTokenGrant` public and protected seams (`validateAuthorizationRequest`, `completeAuthorizationRequest`, `respondToAccessTokenRequest`, `issueAuthCode`, `issueAccessToken`, `makeRedirectUri`, `CryptTrait::decrypt`) are enough; the private ones (`validateAuthorizationCode`, `convertToJWT`) are avoided.
- Product: the roadmap lists API tokens as done; OAuth is new. No visuals beyond the Atrium screen, which reuses the module's existing table/detail components.
- Parallel work: spec `2026-12-18-1224-action-approvals` edits `config/guardian.php` and `Domains\DomainServiceProvider::$providers`; this spec appends sections and providers only.

## Industry standards

Primary sources this design follows:

- OAuth 2.1, draft-ietf-oauth-v2-1-13 — https://datatracker.ietf.org/doc/html/draft-ietf-oauth-v2-1-13 (PKCE for all code flows, no implicit/password, exact redirect matching, refresh rotation for public clients §4.3.1).
- RFC 9700, OAuth 2.0 Security Best Current Practice — https://www.rfc-editor.org/rfc/rfc9700 (§2.1.1 PKCE S256, §2.2 refresh-token rotation and reuse detection §4.14.2, §4.1 exact redirect matching).
- RFC 7636, PKCE — https://www.rfc-editor.org/rfc/rfc7636.
- RFC 8414, Authorization Server Metadata — https://www.rfc-editor.org/rfc/rfc8414 (§3 path insertion, §2 fields).
- RFC 9728, Protected Resource Metadata — https://www.rfc-editor.org/rfc/rfc9728 (§3.1 path insertion, §5.1 `resource_metadata` in `WWW-Authenticate`).
- RFC 6750, Bearer Token Usage — https://www.rfc-editor.org/rfc/rfc6750 (§3 `WWW-Authenticate`, §3.1 `invalid_token` 401 / `insufficient_scope` 403).
- RFC 8707, Resource Indicators — https://www.rfc-editor.org/rfc/rfc8707 (§2 absolute URI without fragment, `invalid_target`, downscoping at the token endpoint).
- RFC 9068, JWT Profile for Access Tokens — https://www.rfc-editor.org/rfc/rfc9068 (§2.1 `typ: at+jwt`, §2.2 claims, §3 default audience).
- RFC 7009, Token Revocation — https://www.rfc-editor.org/rfc/rfc7009 (§2.1 client authentication, §2.2 200 for invalid tokens).
- RFC 7662, Token Introspection — https://www.rfc-editor.org/rfc/rfc7662 (§2.1 protected endpoint, §2.2 response).
- RFC 9207, Authorization Server Issuer Identification — https://www.rfc-editor.org/rfc/rfc9207.
- RFC 7591, Dynamic Client Registration — https://www.rfc-editor.org/rfc/rfc7591 (§3.2.1 response, §3.2.2 errors, §3 initial access token).
- RFC 8252, OAuth for Native Apps — https://www.rfc-editor.org/rfc/rfc8252 (§7.3 loopback redirects, any port).
- RFC 7517, JSON Web Key — https://www.rfc-editor.org/rfc/rfc7517 (JWKS).
- OAuth Client ID Metadata Document, draft-ietf-oauth-client-id-metadata-document-00 — https://datatracker.ietf.org/doc/html/draft-ietf-oauth-client-id-metadata-document-00 (§6 SSRF).
- MCP Authorization, 2025-11-25 — https://modelcontextprotocol.io/specification/2025-11-25/basic/authorization (AS SHOULD support CIMD, `client_id_metadata_document_supported`; DCR MAY; RS MUST serve RFC 9728 and validate audience; 403 `insufficient_scope` with `scope` and `resource_metadata`; refresh rotation for public clients).

## Standards

| Key | Why it applies |
| --- | --- |
| actions/actions-events | New client, grant and token actions with event pairs and transactions. |
| actions/domain-guards | Registration and revocation business rules fail as field-keyed `ValidationException`s (protocol endpoints translate them to OAuth error bodies). |
| architecture/configuration | New `oauth` and `resource_server` sections with banners, safe defaults and fail-loud reads (`*` redirect host refused). |
| architecture/container-bindings | Verifier contract with drivers; Passport bindings extended, not replaced, where possible; scoped vs singleton chosen on purpose (Octane). |
| architecture/dependencies | Passport is required already; `lcobucci/jwt` (league's) is declared since Guardian now uses it directly; no other package added. |
| architecture/domain-modules | Two new domain modules with providers in `DomainServiceProvider`. |
| architecture/naming | Models, actions, data, events, requests, resources named per the table. |
| architecture/public-api | `Guardian::protectResource()` / `Guardian::oauthScopes()` entry points and the facade docblock. |
| architecture/service-providers | Route groups and middleware aliases registered from config flags. |
| data/data-objects | Every action input a `final readonly` Data with `rules()`. |
| data/value-objects | `ProtectedResource`, `AccessTokenClaims`, `Scope` value objects. |
| errors/exceptions | `InvalidAccessTokenException`, client-metadata-document failures under `GuardianException`. |
| http/authorization | Client and grant policies; `guardian.oauth.manage`. |
| http/request-persist | Staff and user endpoints through requests that call one action. |
| http/resources | `OAuthClientResource`, `OAuthGrantResource`. |
| http/routes | Domain routes files, named `guardian.oauth.*`; protocol and well-known routes in their own groups. |
| models/lifecycle-events, models/models, models/migrations, models/stored-identifiers | Two new models (client profile, grant) and their migration. |
| testing/arch-tests, testing/test-layers | Arch rules extended for the adapter namespace; behaviour tested at the action and the protocol surface. |

## Spike result

Proved: RFC 8707 works on Passport 13.14 / league 9.5 with grant subclasses, `Passport::useAccessTokenEntity()` and container extenders, no fork (`tests/Modes/OAuth/ResourceIndicatorSpikeTest.php`). One hypothesis failed and was replaced: a subclassed authorization request cannot carry `resource` through the consent screen, because Passport unserialises the pending request with a class allow-list; resources wait in `guardian_oauth_token_resources` under the client id and the S256 challenge instead. Details in spec.md.

## Decisions taken during build (pending owner review)

- S19. Route names: the protocol and well-known routes are `guardian.protocol.*` (not `guardian.oauth.*`), so they stay out of the user-facing API's route set and its authorization matrix.
- S20. The client and grant management API and the eight MCP tools are always on (Passport is a hard dependency), whether or not `guardian.oauth.enabled` is; only the protocol endpoints and the Passport overrides follow the switch. Registration and Client ID Metadata Documents are read per request (the routes exist while the server is on and answer 404 / resolve nothing while their flag is off).
- S21. `RegenerateOAuthClientSecretAction` was not built (S17 named it): staff revoke and recreate a confidential client instead. Listed as a gap.
- S22. The CIMD fetch pins the connection to the address it checked (`CURLOPT_RESOLVE`), so a second DNS answer cannot redirect it to a private address.
- S23. MCP tools carry explicit `#[Name]`s (`list-oauth-grants-tool`), because laravel/mcp's kebab-casing of `OAuth` gives `o-auth`.

Standards retrospective: four departures logged in `docs/agent/standards-feedback.md` (protocol endpoints answer RFC error bodies, the adapter's side table has no model, read actions dispatch event pairs, `resource_server.enabled` defaults on). The shared standards live in refactor-circus/standards and are not edited from here; no local standard changed.
