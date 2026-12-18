# Tasks: Action approvals

## Group 1: Shared delivery, codes and passkey binding (TwoFactor)
depends on: none
files: src/Domains/TwoFactor/Support/Digits.php, src/Domains/TwoFactor/Services/OneTimeCodes.php, src/Domains/TwoFactor/Contracts/DescribedOneTimeCodeChannel.php, src/Domains/TwoFactor/Contracts/SmsTransport.php, src/Domains/TwoFactor/Data/OneTimeCodeMessage.php, src/Domains/TwoFactor/Channels/*, src/Domains/TwoFactor/Services/SmsTransports.php, src/Domains/TwoFactor/Exceptions/OneTimeCodeDeliveryException.php, src/Domains/TwoFactor/Notifications/OneTimeCodeNotification.php, src/Domains/TwoFactor/TwoFactorServiceProvider.php, src/Domains/TwoFactor/Passkeys/PasskeyCeremony.php, src/Domains/TwoFactor/Services/Factors.php, src/Domains/TwoFactor/Services/PolicyTwoFactorRequirement.php, src/Support/PolicyScopes.php, config/guardian.php (delivery), tests/Fixtures/FakeOneTimeCodeChannel.php, tests/Feature/TwoFactor/DeliveryTest.php, tests/Unit/TwilioSmsTransportTest.php
criteria: 12, 30, 31, 32

- [x] 1.1 Write tests: Twilio request shape and failure wrapping (HTTP faked), driver selection, debug_to rerouting and silence outside production, production mailer refusal, described email/SMS text
- [x] 1.2 Implement `Digits`, `DescribedOneTimeCodeChannel`, `OneTimeCodeMessage`, `SmsTransport`, `TwilioSmsTransport`, `SmsTransports`, `DefaultOneTimeCodeChannel`, mailer refusal, the `delivery` config section, and bind the default channel
- [x] 1.3 Add `PasskeyCeremony::approvalOptions()` / `verifyApprovalAssertion()` and `Factors::verifyApprovalAssertion()`; move policy role/scope matching to `Support\PolicyScopes`
- [x] 1.4 Run composer test:unit; all green

## Group 2: Approval foundation (data, config, registry, binding)
depends on: 1
files: src/Domains/Approval/{Contracts,Data,Enums,Events,Exceptions,Models,Policies,Support}/*, src/Domains/Approval/ApprovalServiceProvider.php, src/Domains/Approval/Approvals.php, src/Facades/Approvals.php, src/Domains/DomainServiceProvider.php, src/Support/Tables.php, src/Domains/Role/Support/GuardianAbilities.php, src/Domains/SecurityEvent/Enums/SecurityEventType.php, config/guardian.php (approvals, tables, policies), database/migrations/2026_12_18_000001_create_guardian_approval_tables.php, tests/Unit/CanonicalJsonTest.php, tests/Feature/Approval/DefinitionsTest.php, tests/Feature/Approval/ApprovalTablesTest.php
criteria: 1, 3, 15, 18

- [x] 2.1 Write tests: RFC 8785 vectors, binding, definition registry errors, code policy floors, tables and models
- [x] 2.2 Implement contracts, value objects, enums, models with lifecycle events and policies, migration, config, abilities, registry, binding, exceptions, provider and facade
- [x] 2.3 Run composer test:unit; all green

## Group 3: The gate, methods and core actions
depends on: 2
files: src/Domains/Approval/Services/*, src/Domains/Approval/Methods/*, src/Domains/Approval/Actions/{Request,Consume,CompleteWithout,Approve,Deny,SendApprovalChallenge,Cancel}*.php, src/Domains/Approval/Data/*, src/Domains/Approval/Events/*, tests/Fixtures/Approvals/*, tests/Feature/Approval/GateTest.php, tests/Feature/Approval/MethodsTest.php, tests/Feature/Approval/LimitsTest.php, tests/Feature/Approval/BypassAndOptOutTest.php
criteria: 2, 4, 5, 6, 7, 9, 10, 11, 12, 13, 14, 16, 17, 19, 21, 22, 25, 27

- [x] 3.1 Write tests: request/reuse/resend/expiry, binding re-check, consume in one transaction, replay, kill switch, requirement precedence, method selection and strength, passkey binding, TOTP, codes and attempts, fail-closed delivery, caps, bypass, opt-out skip, trail and security log, problem documents
- [x] 3.2 Implement `ApprovalGate`, `PolicyApprovalRequirement`, `ApprovalMethods` and the four methods, `ApprovalCodes`, `ApprovalLimits`, `ApprovalTrail`, the gate-only and holder actions
- [x] 3.3 Run composer test:unit; all green

## Group 4: HTTP and MCP surfaces, opt-outs, policies, destinations
depends on: 3
files: src/Domains/Approval/Actions/{List*,Show*,Create*,Delete*,Record*,Revoke*,Start*,Verify*,Remove*}.php, src/Domains/Approval/Http/**, src/Domains/Approval/Mcp/**, src/Domains/Approval/Resources/*, src/Domains/Approval/Concerns/*, src/Domains/Approval/routes.php, src/Mcp/GuardianServer.php, tests/Pest.php, tests/Fixtures/Approvals/ApprovalFixtureServer.php, tests/Feature/Approval/ApprovalRoutesTest.php, tests/Feature/Approval/PoliciesTest.php, tests/Feature/Approval/OptOutsTest.php, tests/Feature/Approval/DestinationsTest.php, tests/Feature/Mcp/ApprovalToolsTest.php, tests/Feature/Approval/PruneTest.php
criteria: 8, 20, 23, 24, 26, 28, 29

- [x] 4.1 Write tests: staff and own lists, show with trail, approve/deny/challenge/cancel over HTTP and MCP, policy CRUD, opt-out record/list/revoke (none over MCP), destination verify/list/remove and its events, the MCP concern on a fixture tool, pruning
- [x] 4.2 Implement the remaining actions, requests, controllers, tools, resources, routes, the `RequiresApproval` concern, parity exceptions and server tools
- [x] 4.3 Run composer test:unit; all green

## Group 5: Package wiring, OpenAPI, client, Atrium, docs
depends on: 4
files: openapi.json, client/**, atrium/src/**, dist/atrium/**, README.md, CHANGELOG.md, AGENTS.md, CLAUDE.md, .agents/skills (none), tests/Feature/ConfigTest.php, tests/Feature/DocsTest.php, tests/Feature/PackageShapeTest.php, tests/Feature/Mcp/GuardianServerTest.php
criteria: 33

- [x] 5.1 Update the wiring tests (config sections, tables, policies, abilities, tool catalog, docs)
- [x] 5.2 Regenerate `openapi.json` and the client, add the Atrium Approvals screen and rebuild `dist/atrium`, write the README section, CHANGELOG and CLAUDE.md/AGENTS.md lines
- [x] 5.3 Run composer test; all green
