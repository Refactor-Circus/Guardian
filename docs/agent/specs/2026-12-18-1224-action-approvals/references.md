# Action approvals — References

## Requirements source (not a contract): legacy app `app/Domains/Authorization`

The legacy app is read for what the gate must do and the lessons it learned. Its names, outcome shapes and OTP-only model are not carried over (see shape.md, Revision 2).

Root: `<legacy-app>/app/Domains/Authorization/`.

| Location | Relevance | What to take |
|---|---|---|
| `Services/AuthorizationGate.php` | The gate's `run()`: assert registered; ungated when the feature is off for actor and subject; prepare (subject → canonical JSON → hash, target, channel constraint, effective policy); staff bypass; current opt-out → skip; code given → confirm; else request or resend | The decision order, and the closure that must return `Produced` |
| `Contracts/ActionDefinitionContract.php` | Per-action definition: `key`, `subject`, `target`, `channels`, `policy`, `allowsStaffBypass`, `messages`, `optOutNotice`, `results`, `llmCopy` | Shape of Guardian's `ApprovalDefinition` contract |
| `Support/ActionDefinitions.php`, `Exceptions/UnknownActionDefinitionException.php`, `InvalidActionDefinitionException.php` | Registry and validation | Registration at boot; fail loud on unknown keys |
| `Actions/RequestAuthorizationAction.php`, `ConfirmAuthorizationAction.php`, `CompleteWithoutCodeAction.php`, `RecordCodeDeliveryAction.php` | Request, resend, confirm, bypass/skip, delivery outcome | Transactions, kill on max attempts, mark completed in the same transaction as the work |
| `Data/Outcomes/*` (Pending, Completed, AlreadyCompleted, Expired, Invalid, NothingPending, CapRefused) | Gate result types | The outcome set and the response shapes |
| `Data/EffectiveCodePolicy.php`, `CodePolicyOverride.php`, `config.php` (`code`, `resend`) | Global defaults plus per-action override | Config section and override merge |
| `Support/SendCaps.php`, `Data/CapBreach.php`, `Enums/AuthorizationCapEnum.php`, `Exceptions/SmsDailyCeilingReachedException.php` | Per user, per destination, SMS daily ceiling, failed-attempt cap | Rolling-hour counters; SMS ceiling → email fallback |
| `Support/ChannelResolver.php`, `Data/ChannelConstraint.php`, `Data/ResolvedChannel.php`, `Support/DestinationMask.php`, `Support/SmsNumber.php` | Choosing SMS vs email; masking | Resolution order, and masking (compare with Guardian `Support\Mask`) |
| `Services/EmailCodeSender.php`, `Support/CodeEmailRoute.php`, `Notifications/AuthorizationCodeNotification.php`, `Notifications/Middleware/FailOnCodeNotSent.php` | Email delivery that fails closed on `log`/`array`; `live` / `debug_to` | Fail-closed mailer check |
| `Services/SmsCodeSender.php`, `TwilioSmsClient.php`, `TwilioHttpTransport.php`, `Contracts/TwilioSmsClientContract.php`, `Notifications/Channels/SmsChannel.php`, `Support/SmsText.php`, `config.php` (`sms`) | Twilio delivery, A2P sender, timeouts, `live` / `debug_to` | The Twilio `OneTimeCodeChannel` driver |
| `Actions/RecordOptOutAction.php`, `RevokeOptOutAction.php`, `ListOptOutStatesAction.php`, `Actions/Concerns/WritesConsents.php`, `Support/ConsentState.php`, `Rules/OffersOptOut.php`, `Rules/CurrentOptOutNotice.php`, `Data/ActionNotice.php`, `Data/OptOutState.php` | Opt-outs with notice version and consent records | The consent model and the notice-version rule |
| `Actions/Concerns/WritesAuthorizationTrail.php`, `Enums/AuthorizationEventTypeEnum.php`, `Models/AuthorizationEventModel.php` | The trail | Event types; append-only |
| `Models/AuthorizationModel.php`, `AuthorizationConsentModel.php`, `AuthorizationChannelPreferenceModel.php`, `Enums/AuthorizationStatusEnum.php`, `AuthorizationKillReasonEnum.php`, `AuthorizationSurfaceEnum.php` | Data model | Columns and statuses (migrations in `<legacy-app>/database/core/migrations`, grep `authorization`) |
| `Support/SubjectHasher.php`, `CanonicalJson.php`, `CodeHasher.php` | Subject binding and code hashing | Canonical JSON plus HMAC; compare with Guardian `Support\CodeHash` |
| `Actions/IndexAuthorizationsAction.php`, `ShowAuthorizationAction.php`, `Http/Controllers/AuthorizationController.php`, `Mcp/Tools/ListAuthorizationsTool.php`, `ShowAuthorizationTool.php`, `Resources/*`, `Support/ValidatesAuthorizationFilters.php` | Staff read API and MCP | Filters and the detail resource |
| `Http/Controllers/AuthorizationOptOutController.php`, `Http/Requests/*OptOut*` | Opt-out HTTP | Route shapes |
| `Atrium/AuthorizationPlugin.php`, `Http/Controllers/AuthorizationScreenController.php` | Staff screen (PHP, in the legacy app) | Columns and filters for Guardian's JS screen |
| `Jobs/PushAuthorizationEventToHubJob.php`, `Listeners/DispatchPushAuthorizationEventToHubListener.php` | Host hub push | **Not ported**: the host listens to Guardian's approval events |
| Callers: `<legacy-app>/app/Domains/User/Authorization/*Definition.php`, `<legacy-app>/app/Domains/Order/Authorization/SubmitOrderDefinition.php`, `<legacy-app>/app/Mcp/Tool.php` | Real definitions, and how MCP tools take `authorization_code` | Test fixtures, and the MCP tool concern |
| Tests: `<legacy-app>/tests` (grep `Authorization`) | Behaviour to keep | Port as package tests |

## Guardian patterns to reuse

| Location | Relevance | Pattern |
|---|---|---|
| `src/Domains/TwoFactor/Services/OneTimeCodes.php`, `Support/CodeHash.php`, `Support/Mask.php`, `Models/OneTimeCodeModel.php` | Code storage, verify, TTL, per-user send limit | Extract or share (D-003) |
| `src/Domains/TwoFactor/Contracts/OneTimeCodeChannel.php`, `Channels/MailOneTimeCodeChannel.php` | Delivery seam | The Twilio driver implements it |
| `src/Domains/TwoFactor/Models/TwoFactorPolicyModel.php`, `Services/PolicyTwoFactorRequirement.php`, `Contracts/TwoFactorRequirement.php`, migration `2026_11_24_000006_create_guardian_two_factor_policy_tables.php` | Policy scopes (scope type/id, role) and the replaceable requirement | Approval policies (D-002) |
| `src/Domains/Token/Drivers/PassportTokenDriver.php`, `SanctumTokenDriver.php`, `guardian.tokens.driver` | Config-selected driver | SMS driver selection |
| `src/Domains/TwoFactor/Passkeys/*` | WebAuthn registration and assertion | Passkey approval with a challenge bound to the transaction (D-004); confirm in write-spec that the WebAuthn library accepts a caller-built challenge |
| `src/Domains/SecurityEvent` (`RecordSecurityEventAction`) | Security log | Log approval events (HMACs only) |
| `src/Domains/Role/Support/GuardianAbilities.php` | Abilities | `guardian.approvals.view`, `guardian.approvals.bypass`, `guardian.approval-policies.manage` |
| `tests/Pest.php` `PARITY_EXCEPTIONS`, `tests/ArchTest.php` | HTTP/MCP parity, arch | New actions reachable on both surfaces |
| `atrium/src/integration.json` | JS module manifest | The new Approvals screen |

## Downstream consumers (separate specs, not planned here)

- Polycart: an approval-gated order submit.
- Planned Payments package (the host app's `docs/agent/product/parity/new-packages/payments/`): pay or store a card.
- Planned Addressbook package (`…/new-packages/addressbook/`): mirrors Guardian's verified-destination events onto contact points; Guardian remains the authority (D-010).
- The host app: action definitions, hub push listener, notice text.

## Industry references

- OWASP Transaction Authorization Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/Transaction_Authorization_Cheat_Sheet.html
- OWASP ASVS 5.0: https://owasp.org/www-project-application-security-verification-standard/
- NIST SP 800-63B-4: https://pages.nist.gov/800-63-4/sp800-63b.html
- Commission Delegated Regulation (EU) 2018/389 (PSD2 RTS on SCA), Art. 5 dynamic linking: https://eur-lex.europa.eu/eli/reg_del/2018/389/oj
- W3C Web Authentication Level 3: https://www.w3.org/TR/webauthn-3/
- W3C Secure Payment Confirmation (later method): https://www.w3.org/TR/secure-payment-confirmation/
- RFC 8785 JSON Canonicalization Scheme; RFC 9457 Problem Details; RFC 2104 HMAC.
