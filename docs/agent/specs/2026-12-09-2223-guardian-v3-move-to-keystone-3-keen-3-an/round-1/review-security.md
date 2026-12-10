VERDICT: PASS

Security review of src/ and config/ diff: history rule denies guests, requires guardian.security.view for whole history, uses view/viewAny policies per record; guest password routes still exclude every auth entry, now read from Package::routeMiddleware(); redaction of 2FA secrets kept; the config banner documents the new exposure. No findings.
