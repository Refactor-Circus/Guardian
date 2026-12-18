# Tasks: OAuth authorization and resource server

## Group 1: Spike and Passport adapter core
depends on: none
files: src/Domains/OAuth/Passport/*, src/Domains/OAuth/Passport/Grants/*, src/Domains/OAuth/OAuthServiceProvider.php, src/Domains/OAuth/Services/{ScopeCatalog,ClientScopes,GrantLedger}.php, src/Domains/OAuth/Support/{PublicHosts,RedirectUris}.php, src/Domains/OAuth/Models/*, src/Domains/OAuth/Events/OAuth{Client,Grant}*Event.php, src/Domains/OAuth/Policies/*, src/Domains/OAuth/Enums/*, database/migrations/2026_12_18_000001_create_guardian_oauth_tables.php, src/Support/{Tables,Issuer}.php, config/guardian.php, src/Domains/DomainServiceProvider.php, tests/OAuthTestCase.php, tests/Pest.php, tests/Modes/OAuth/{helpers,ResourceIndicatorSpikeTest,AuthorizationServerTest}.php
criteria: 9, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 29

- [ ] 1.1 Spike: write the RFC 8707 end-to-end test (authorize → consent → token → refresh) and make it pass with grant subclasses and the token entity; record the result in spec.md
- [ ] 1.2 Write tests for PKCE S256, implicit/password refused, invalid_target, downscoping, client credentials aud, RFC 9068 claims and guard, RFC 9207 iss, refresh reuse, client scope narrowing, CIMD
- [ ] 1.3 Implement the adapter, scope catalog, client scopes, models, migration, config
- [ ] 1.4 Run composer test:unit; all green

## Group 2: Resource server
depends on: none
files: src/Domains/ResourceServer/**, tests/Modes/OAuth/ResourceServerTest.php, tests/Feature/ResourceServer/*.php
criteria: 1, 2, 3, 4, 5, 6, 7, 8

- [ ] 2.1 Write tests for the registry, metadata routes, middleware challenges, JWT and introspection verifiers
- [ ] 2.2 Implement the domain and its provider
- [ ] 2.3 Run composer test:unit; all green

## Group 3: Protocol endpoints and grant/client actions
depends on: 1, 2
files: src/Domains/OAuth/{Actions,Data,Events,Http,Mcp,Resources,Services/OAuthLog.php,Support/ClientAuthentication.php}/**, src/Domains/OAuth/{routes,protocol,well-known}.php, src/Domains/SecurityEvent/Enums/SecurityEventType.php, src/Domains/Role/Support/GuardianAbilities.php, src/Mcp/GuardianServer.php, src/Guardian.php, src/Facades/Guardian.php, tests/Pest.php, tests/Modes/OAuth/{MetadataTest,RevocationTest,IntrospectionTest,RegistrationTest,GrantsTest,ClientsTest,OAuthActionsTest}.php
criteria: 10, 11, 23, 24, 25, 26, 27, 28, 30, 31, 32, 33, 34, 35, 36, 37, 38, 39

- [ ] 3.1 Write tests for metadata, JWKS, revocation, introspection, registration, grants and clients over HTTP and MCP
- [ ] 3.2 Implement actions, data, events, requests, tools, resources, routes, ability, security event types, facade
- [ ] 3.3 Run composer test:unit; all green

## Group 4: Package surfaces
depends on: 3
files: tests/ArchTest.php, composer.json, README.md, CHANGELOG.md, UPGRADE.md, CLAUDE.md, AGENTS.md, resources/boost/**, openapi.json, client/**, atrium/src/**, dist/atrium/**, tests/Feature/{ConfigTest,DocsTest,PackageShapeTest,MigrationsTest,Mcp/GuardianServerTest,...}.php, docs/agent/standards-feedback.md
criteria: 40, 41, 42, 43

- [ ] 4.1 Update the package-shape, config, docs and arch tests for the new surface
- [ ] 4.2 Widen the arch rule for the adapter; declare lcobucci/jwt; docs (README, CHANGELOG, UPGRADE, Boost skill); regenerate openapi.json and the client; Atrium screens; rebuild dist/atrium
- [ ] 4.3 Run composer test; all green
