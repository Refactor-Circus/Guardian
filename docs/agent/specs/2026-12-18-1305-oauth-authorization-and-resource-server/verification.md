# Verification: OAuth authorization and resource server

Date: 2026-12-18 · Result: PASS

Test files: `AS` = tests/Modes/OAuth/AuthorizationServerTest.php, `PE` = tests/Modes/OAuth/ProtocolEndpointsTest.php, `RS` = tests/Modes/OAuth/ResourceServerTest.php, `FRS` = tests/Feature/ResourceServer/ResourceServerTest.php, `MG` = tests/Modes/OAuth/ManagementTest.php, `CM` = tests/Modes/OAuth/ClientMetadataDocumentTest.php, `SP` = tests/Modes/OAuth/ResourceIndicatorSpikeTest.php.

| Check | Result | Detail |
| --- | --- | --- |
| Criterion 1: resource registry, config without uri fails loud | pass | RS "lists resources registered through the facade"; FRS "fails loud for a configured resource without a uri, and serves no root document nobody registered" |
| Criterion 2: RFC 9728 metadata routes | pass | RS "serves RFC 9728 metadata for a registered resource at its path"; FRS "keeps Passport as it is while the authorization server is off" (route present) |
| Criterion 3: 401 challenge with resource_metadata; keyless middleware | pass | RS "challenges a request without a token, pointing at the metadata"; FRS "accepts another server's token checked against its JWKS" (`api/reports/latest`) |
| Criterion 4: invalid_token cases (malformed, signature, expiry, revoked, typ, issuer, aud) | pass | RS "refuses a token for another audience, a malformed one and a revoked one", "refuses a token from an issuer the resource does not trust"; FRS "refuses an expired token, a wrong typ, an untrusted issuer, an HMAC token and a missing scope" |
| Criterion 5: 403 insufficient_scope with scope | pass | RS "answers 403 insufficient_scope with the scope to ask for" |
| Criterion 6: claims on the request | pass | RS "accepts a token for this resource with the scope" (`sub` from `guardian.access_token`) |
| Criterion 7: jwt verifier (JWKS, local key, no none/HMAC, revocation) | pass | FRS "accepts another server's token checked against its JWKS", HMAC case; RS revoked case (local key) |
| Criterion 8: introspection verifier, caching, unknown verifier | pass | FRS "asks the authorization server when configured to introspect", "fails loud for a resource nobody registered or an unknown verifier" |
| Criterion 9: off by default keeps Passport | pass | FRS "keeps Passport as it is while the authorization server is off" |
| Criterion 10: RFC 8414 metadata | pass | PE "serves RFC 8414 metadata from the scope catalog" |
| Criterion 11: JWKS with token kid | pass | PE "publishes the signing key under the kid its tokens carry" |
| Criterion 12: scope catalog (config, Guardian::oauthScopes, abilities) | pass | PE "serves RFC 8414 metadata from the scope catalog", "advertises scopes other packages register and, when asked, every ability" |
| Criterion 13: S256 required for every client | pass | AS "refuses an authorization request without an S256 code challenge" (no challenge, plain), "requires PKCE of confidential clients too" |
| Criterion 14: no implicit or password | pass | AS "refuses the implicit and password grants" |
| Criterion 15: invalid_target at /authorize, required resource | pass | AS "refuses a resource that is unregistered, relative or has a fragment…", "requires a resource when configured to" |
| Criterion 16: resources bound to the code, narrowing, default audience | pass | SP; AS "narrows aud to the requested subset and refuses a resource outside the grant", "uses the default audience when no resource was asked for" |
| Criterion 17: refresh keeps, narrows, refuses wider | pass | SP (refresh keeps aud); AS "narrows on refresh to a resource the grant holds", wider case in "narrows aud to the requested subset…" |
| Criterion 18: client credentials aud | pass | AS "stamps the requested resource on client credentials tokens" |
| Criterion 19: RFC 9068 claims, Passport guard | pass | SP (typ, aud, client_id, iss, scope, integer iat); AS "authenticates its tokens on Passport's guard, with the right client" |
| Criterion 20: iss on authorization responses | pass | SP (`iss` on the code redirect); AS S256 error redirect carries `iss` |
| Criterion 21: refresh reuse revokes family and grant | pass | AS "revokes the token family and the grant when a rotated refresh token comes back" |
| Criterion 22: client profile scopes, unprofiled, revoked | pass | AS "grants no scope beyond the client profile", "narrows clients without a profile to unprofiled_scopes"; MG "grants a revoked client nothing should it come back" |
| Criterion 23: RFC 7009 revocation | pass | PE "revokes an access token for the client that holds it…", "revokes a refresh token with its access token", "refuses revocation to a client that fails authentication" |
| Criterion 24: RFC 7662 introspection | pass | PE "introspects a token for a resource server that may", "refuses introspection to public clients and to confidential ones without the right" |
| Criterion 25: registration on/off, rate limit, initial access token | pass | PE "is not found while off", "is rate limited per address", "requires the initial access token when one is set" |
| Criterion 26: redirect URI policy, `*` refused | pass | PE "refuses redirect URIs on unlisted hosts…", "accepts a private-use redirect scheme only when configured", "refuses to boot with a wildcard redirect host" |
| Criterion 27: registered scopes never null | pass | PE "registers a public client with the default scopes, never all of them", "keeps requested scopes within the allowed ones" |
| Criterion 28: registration response, confidential secret, event | pass | PE "registers a public client…", confidential case in "refuses redirect URIs on unlisted hosts, and confidential clients unless allowed" |
| Criterion 29: Client ID Metadata Documents | pass | CM (all four tests) |
| Criterion 30: grant recorded on approval | pass | AS "records the grant and its approval"; "records every access token it issues" |
| Criterion 31: user lists and disconnects apps | pass | MG "lists and disconnects the signed-in user's apps, over HTTP and MCP alike" |
| Criterion 32: staff manage a user's grants; 403 without the ability | pass | MG "lets staff list and disconnect another user's apps"; tests/Feature/Authorization (HttpAuthorizationTest, McpAuthorizationTest, OAuth routes and tools in the matrix) |
| Criterion 33–37: clients list, create (HTTP), update, adopt, revoke | pass | MG "creates a client for staff with explicit scopes…", "lists, updates, adopts and revokes clients over HTTP and MCP" |
| Criterion 38: event pairs, transactions, parity | pass | tests/ArchTest.php (action event gaps, "every action is reachable from the HTTP API and MCP" with the S17 exceptions) |
| Criterion 39: `guardian.oauth.manage` defined and documented | pass | tests/Feature/DocsTest.php "names every ability Guardian defines" |
| Criterion 40: arch rules (Passport/league only in the adapter, new domains Roster-free) | pass | tests/ArchTest.php "only the Passport adapter uses Laravel\Passport", "only the Passport adapter uses League\OAuth2\Server", "the new domains use nothing in Roster" |
| Criterion 41: migration through Tables, published, in CHANGELOG | pass | tests/Feature/MigrationsTest.php, tests/Feature/PackageShapeTest.php "names its tables through Tables…", tests/Feature/ConfigTest.php |
| Criterion 42: openapi.json, client, Atrium screens | pass | tests/Feature/OpenApiTest.php; tests/Feature/AtriumModuleTest.php; atrium/test/admin/oauth-clients.test.ts, atrium/test/security/security.test.ts (Vitest 267/267, typecheck, build) |
| Criterion 43: README, laravel/mcp rule, config | pass | tests/Feature/DocsTest.php "documents the OAuth servers and how they sit beside laravel/mcp", "names every middleware alias…" |
| Tasks | pass | every box ticked |
| Full gate | pass | `composer test`: PHPStan 0 errors, Pint passed, type coverage 100%, Pest 1582 tests (1581 passed, 1 skipped, pre-existing) |
| Standards drift | pass | `vendor/bin/ringside check`: passed |

## Failures

None.

## Tasks to reopen

None.
