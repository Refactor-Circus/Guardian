# Verification: Action approvals

Date: 2026-12-18 · Result: PASS (two criteria met with a recorded deviation, D-015 and D-016, pending owner review)

| Check | Result | Detail |
| --- | --- | --- |
| Criterion 1: definitions, malformed/duplicate/unknown keys | pass | tests/Feature/Approval/DefinitionsTest.php "registers definitions and lists their keys", "refuses a malformed key, an empty title or an unknown minimum method", "refuses a key another definition already holds", "refuses to run an action nobody registered rather than run it ungated" |
| Criterion 2: run once, approval_required with the approval | pass | tests/Feature/Approval/GateTest.php "asks for approval instead of running, by a code that states the action", "runs the action once the holder answers with the code, then never again" |
| Criterion 3: HMAC of RFC 8785 canonical JSON | pass | tests/Feature/Approval/CanonicalJsonTest.php (all four tests) |
| Criterion 4: changed parameters cancel and refuse | pass | GateTest "asks afresh, and cancels the old approval, when the action changed"; tests/Feature/Mcp/ApprovalToolsTest.php "refuses the code when the arguments changed, and runs nothing" |
| Criterion 5: consume and work in one transaction | pass | GateTest "leaves the approval approved when the work fails, so nothing is half done", "runs the action once ... then never again" |
| Criterion 6: reuse pending, resend, expiry | pass | GateTest "reuses the approval already waiting ...", "answers 410 for an approval whose time ran out, and marks it expired"; LimitsTest "resends the code after the interval, up to the limit" |
| Criterion 7: kill switch and mode off | pass | GateTest "runs ungated, recording nothing, under the kill switch or an off requirement", "keeps the gate on for any value of the kill switch but false" |
| Criterion 8: approval policies over HTTP and MCP | pass | tests/Feature/Approval/PoliciesTest.php "creates, lists and deletes approval policies", "refuses an unknown mode, action key or method, field by field"; ApprovalToolsTest "creates an approval policy as a tool" |
| Criterion 9: most restrictive policy, strongest minimum, replaceable requirement | pass | GateTest "keeps the most restrictive matching policy"; MethodsTest "holds the method to the strongest minimum of the definition and the policies"; PoliciesTest "covers a role's holders only"; `ApprovalServiceProvider` scopedIf `ApprovalRequirement` |
| Criterion 10: usable methods and order | pass | MethodsTest "narrows and orders the methods by the definition", "sends codes to a confirmed method, then a verified destination, then the verified account email", "never sends to an account email nobody verified", "refuses a method the holder cannot use" |
| Criterion 11: SMS strictly enabled, daily ceiling falls back | pass | MethodsTest "offers SMS only while it is strictly enabled"; LimitsTest "falls back from SMS to email past the daily text ceiling" |
| Criterion 12: passkey bound to the transaction | pass | MethodsTest "prefers a passkey, signing over the transaction itself", "refuses a passkey assertion made for another challenge" |
| Criterion 13: TOTP once per step | pass | MethodsTest "approves with an authenticator app code, once per time step" |
| Criterion 14: email/SMS codes, HMAC bound to the approval | pass | MethodsTest "states the action in the code message", "accepts a code only for the approval it was sent for"; tests/Feature/TwoFactor/DeliveryTest.php "draws codes of the asked length from the CSPRNG" |
| Criterion 15: code policy floors | pass | DefinitionsTest "holds code policies to the NIST floors and keeps the stronger of two"; MethodsTest "uses the longer code and shorter life a definition asks for" |
| Criterion 16: fail closed, approval_unavailable | pass | GateTest "fails closed with 503 when the code cannot be sent", "answers 503 when the holder has no way to approve" |
| Criterion 17: caps and Retry-After | pass | tests/Feature/Approval/LimitsTest.php "caps the codes sent to one holder an hour", "caps the codes sent to one destination an hour, across holders", "caps wrong answers per holder an hour, across approvals", "switches a cap off when it is null" |
| Criterion 18: masked, encrypted destinations | pass | ApprovalToolsTest "answers approval_required with what is approved ..." (`a***@example.com`); `ApprovalModel` encrypted cast; GateTest "keeps a trail and logs approvals and failures, never the code" |
| Criterion 19: staff bypass | pass | tests/Feature/Approval/BypassAndOptOutTest.php "lets staff with the bypass ability act for someone else, recorded as bypassed", "gates staff without the ability, or on a definition that forbids bypass, asking the holder", "never lets a holder bypass their own approval" |
| Criterion 20: opt-outs recorded, listed, revoked, not on MCP | pass | tests/Feature/Approval/OptOutsTest.php (all four tests); `PARITY_EXCEPTIONS` in tests/Pest.php (D-013) |
| Criterion 21: skipped under optional_opt_out | pass | BypassAndOptOutTest "skips approval for a holder who opted out under an optional policy, with opt-outs on", "ignores an opt-out unless every condition holds" |
| Criterion 22: append-only trail without secrets | pass | ApprovalTablesTest "never changes a trail entry once written"; GateTest "keeps a trail and logs approvals and failures, never the code" |
| Criterion 23: staff and holder listing | pass | tests/Feature/Approval/ApprovalRoutesTest.php "lists every approval for staff, filtered, and shows one with its trail", "lists the holder's own approvals only"; ApprovalToolsTest "lists, shows and approves the holder's own approvals as tools" |
| Criterion 24: approve, deny, resend, cancel; holder only | pass | ApprovalRoutesTest "lets the holder approve out of band ...", "lets the holder deny ...", "resends the code after the interval", "lets the holder or whoever asked cancel, nobody else", "hides another holder's approval from approve, deny and challenge"; GateTest "refuses another holder's approval id" |
| Criterion 25: RFC 9457 problems | pass | GateTest "renders an RFC 9457 problem document", "refuses a wrong code, counting it, ..."; ApprovalRoutesTest "answers a wrong code with an RFC 9457 problem" |
| Criterion 26: `RequiresApproval` concern | pass, deviation | ApprovalToolsTest "answers approval_required with what is approved, then runs on the same call plus the code". approval_required is a structured tool error, not a non-error result (D-015) |
| Criterion 27: security log | pass | GateTest "keeps a trail and logs approvals and failures, never the code"; OptOutsTest "records, lists and revokes an opt-out, logging each"; DestinationsTest "proves an email address ..." |
| Criterion 28: pruning | pass | ApprovalTablesTest "prunes ended approvals and their trail past the retention, keeping live and recent ones", "keeps every approval when the retention is null" |
| Criterion 29: verified destinations | pass | tests/Feature/Approval/DestinationsTest.php (all four tests) |
| Criterion 30: SMS driver, Twilio over HTTP client | pass | DeliveryTest "posts a text to Twilio's Messages API with basic auth, the sender and a timeout, and no SDK", "sends through a Messaging Service when one is set", "wraps a refusal without leaking the number or the text", "wraps a connection failure", "refuses to send without credentials or a sender", "uses a host's own transport class, and refuses an unknown driver" |
| Criterion 31: debug_to outside production | pass | DeliveryTest "reroutes every text to debug_to outside production", "sends no text outside production without debug_to", "ignores debug_to in production" |
| Criterion 32: production mailer refusal | pass | DeliveryTest "refuses the log and array mailers in production, failing closed", "sends through the log mailer outside production" |
| Criterion 33: package wiring and docs | pass, deviation | tests/Feature/ConfigTest.php, PackageShapeTest.php, Role/SyncPermissionsTest.php, OpenApiTest.php, DocsTest.php, AtriumModuleTest.php, the parity test in tests/Pest.php; atrium/test/security/security.test.ts "approvals" (vitest, 264 passed). The Atrium UI was a section of `guardian.security`, not a separate Approvals screen (D-016). Re-verified 2026-12-18 at the suite 4.0 integration: the `guardian.approvals` screen landed (`atrium/src/pages/approvals/index.vue`, `atrium/test/admin/approvals.test.ts` with its WCAG 2.2 AA checks, `atrium/test/integration.test.ts` at 17 screens); vitest 281 passed, `src/integration.json` byte-identical to Atrium's `tests/Fixtures/Manifests/guardian/integration.json` |
| Tasks | pass | every box in tasks.md is ticked |
| Full gate | pass | `composer test` exit 0: phpstan 0 errors, pint passed, type coverage 100%, pest 1694 passed, 1 skipped (pre-existing), 6584 assertions |
| Standards drift | pass | `vendor/bin/ringside check`: "ringside: check passed." |

## Failures

None.

## Notes

- Groups 2 and 3 were committed together (`0914967`): the provider registers group 3's methods with group 2's gate.
- `vendor/bin/ringside impact` was not run: neither implement nor verify-spec calls for it, and it would create worktrees in Barker's checkout, outside this job's worktree. `--list` names one consumer, Barker.
