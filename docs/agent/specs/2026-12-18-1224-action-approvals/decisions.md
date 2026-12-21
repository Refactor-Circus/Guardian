# Decisions: Action approvals

Final answers recorded during the build. The owner was not available to ask; each was decided during build, pending owner review. The write-spec decisions W-1 to W-10 are in spec.md (Design).

## D-011: Approve the written spec without a spec-review pass
- Choice: approved as written; spec review skipped for this job.
- Rationale: decided during build, pending owner review. The job ran write-spec → create-tasks → implement → verify-spec; every open point took shape.md's recommendation or the industry-standard option (W-1 to W-10).
- Date: 2026-12-18
- Raised by: build agent

## D-012: MCP approves by code only
- Choice: the `approve-approval-tool` takes a code; passkey assertions are HTTP only.
- Rationale: decided during build, pending owner review. An agent cannot produce a WebAuthn assertion; the holder's browser can.
- Date: 2026-12-18
- Raised by: build agent

## D-013: Opting out and verifying a destination stay off MCP
- Choice: `RecordApprovalOptOut`, `StartDestinationVerification` and `VerifyDestination` are HTTP only, listed in `PARITY_EXCEPTIONS`; listing, revoking and removing are tools.
- Rationale: decided during build, pending owner review. Consent and proving an address must come from the person, not an agent acting for them (criterion 20 for opt-outs; the same reasoning for destinations).
- Date: 2026-12-18
- Raised by: build agent

## D-014: The approval tools go last in `GuardianServer::TOOLS`
- Choice: the 14 tools are appended after the SCIM tools.
- Rationale: decided during build, pending owner review. `search_tools` pages by 50 and the existing catalog tests pin the SSO/SCIM tools to the first page; appending keeps every earlier tool where clients found it.
- Date: 2026-12-18
- Raised by: build agent

## D-015: `RequiresApproval` answers approval_required as a structured tool error
- Choice: `withApproval()` returns `isError: true` with the problem document as structured content, for `approval_required` too, instead of a non-error result (criterion 26 said "not an error").
- Rationale: decided during build, pending owner review. A host tool's `outputSchema` describes its action's result; a non-error approval_required would break that schema for every client that validates it. The structured content carries the same fields, and the server instructions tell the agent to retry with the code.
- Date: 2026-12-18
- Raised by: build agent

## D-016: The Atrium approvals UI is a section of the security screen, not a new screen
- Choice: `guardian.security` gains "Waiting for your approval" (list pending, approve with a code, refuse). No staff Approvals screen yet.
- Rationale: decided during build, pending owner review. Guardian's screen keys must match Atrium's own fixture (`@refactor-circus/atrium/fixtures/integrations/guardian.json`, in the Atrium repo), which this job may not change. A draft staff screen is kept outside the repo for the follow-up in Atrium.
- Date: 2026-12-18
- Raised by: build agent
- Resolved 2026-12-18 (suite 4.0 integration): Atrium's fixture now has `guardian.approvals`, so the staff screen landed from `drafts/atrium-approvals/` as `guardian.approvals` at `/guardian/approvals` ("Action approvals", Security nav sort 70). The security screen's section stays for the holder's own approvals.

## D-017: Phpstan analyses `tests/Fixtures/Approvals`
- Choice: the path is added to `phpstan.neon.dist`.
- Rationale: decided during build, pending owner review. The fixture tool is the only user of `RequiresApproval` in the repo; without it phpstan reports the trait unused.
- Date: 2026-12-18
- Raised by: build agent
