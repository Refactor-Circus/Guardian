// src/components/admin/admin.ts
var e = /* @__PURE__ */ "login.succeeded,login.failed,login.locked_out,login.suspicious,logout,password.reset,password.changed,password.breach_check_unavailable,two_factor.enabled,two_factor.disabled,two_factor.challenge_passed,two_factor.challenge_failed,two_factor.recovery_code_used,two_factor.recovery_codes_regenerated,two_factor.policy_conflict,passkey.sign_count_mismatch,session.revoked,device.new,token.issued,token.revoked,ip.denied,lockout.cleared,approval.approved,approval.denied,approval.failed,approval.bypassed,approval.skipped,approval.opt_out_recorded,approval.opt_out_revoked,destination.verified,destination.removed,oauth.client_registered,oauth.client_updated,oauth.client_revoked,oauth.grant_approved,oauth.grant_revoked,oauth.token_issued,oauth.token_revoked,oauth.refresh_token_reused".split(","), t = [
	"pending",
	"approved",
	"consumed",
	"denied",
	"expired",
	"cancelled",
	"bypassed",
	"skipped"
], n = "login.locked_out", r = [
	"totp",
	"email",
	"sms",
	"passkey"
];
function i(e) {
	return e?.mode === "allowlist" ? "allowlist" : "denylist";
}
function a(e) {
	return `/guardian/security-events/${encodeURIComponent(e)}`;
}
function o(e) {
	return c(e, "00:00:00.000");
}
function s(e) {
	return c(e, "23:59:59.999");
}
function c(e, t) {
	if (!/^\d{4}-\d{2}-\d{2}$/.test(e)) return null;
	let n = /* @__PURE__ */ new Date(`${e}T${t}`);
	return Number.isNaN(n.getTime()) ? null : n.toISOString();
}
function l(e) {
	return typeof e == "string" ? e : e === void 0 ? "" : JSON.stringify(e);
}
export { l as a, i as c, e as i, o as l, n, s as o, r, a as s, t };
