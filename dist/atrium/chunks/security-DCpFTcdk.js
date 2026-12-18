import { t as e } from "./GuardianState-DytBr9ih.js";
import { c as t, d as n, f as r, i, l as a, o } from "./guardian-BXKFb2X7.js";
import { t as s } from "./GuardianActionError-DKEMy_E4.js";
import { t as c } from "./GuardianTwoFactorMethods-BK8U3knH.js";
import { AtriumIntegrationScreen as l, useAtriumScreen as u, useHead as d } from "@refactor-circus/atrium";
import { Fragment as f, computed as p, createBlock as m, createCommentVNode as h, createElementBlock as g, createElementVNode as _, createTextVNode as v, createVNode as y, defineComponent as b, isRef as x, onBeforeUnmount as S, openBlock as C, reactive as w, ref as T, renderList as E, toDisplayString as D, unref as O, withCtx as k, withModifiers as A } from "vue";
import { UAlert as j, UBadge as M, UButton as N, UCard as P, UCheckbox as F, UDashboardNavbar as I, UDashboardPanel as L, UFormField as R, UInput as z } from "@refactor-circus/atrium/ui";
import { useI18n as B } from "vue-i18n";
// src/components/security/security.ts
var V = {
	tokenAbilities: ["*"],
	tokenMaxLifetimeDays: 365
};
function H(e) {
	let t = Array.isArray(e?.token_abilities) ? e.token_abilities.filter((e) => typeof e == "string" && e !== "") : [], n = e?.token_max_lifetime_days;
	return {
		tokenAbilities: t.length > 0 ? t : V.tokenAbilities,
		tokenMaxLifetimeDays: n === null ? null : typeof n == "number" && n > 0 ? n : V.tokenMaxLifetimeDays
	};
}
function U(e) {
	let t = (e) => String(e).padStart(2, "0");
	return `${e.getFullYear()}-${t(e.getMonth() + 1)}-${t(e.getDate())}`;
}
function ee(e, t = /* @__PURE__ */ new Date()) {
	if (e === null) return null;
	let n = new Date(t);
	return n.setDate(n.getDate() + e), U(n);
}
function te(e) {
	return (/* @__PURE__ */ new Date(`${e}T23:59:59`)).toISOString();
}
// src/components/security/SecurityActivity.vue?vue&type=script&setup=true&lang.ts
var W = { class: "font-semibold" }, G = { class: "divide-y divide-default text-sm" }, K = ["data-testid"], q = { class: "font-mono" }, J = { class: "text-muted" }, Y = {
	key: 0,
	class: "py-2 text-muted"
}, X = { class: "mt-3 flex gap-2" }, Z = /* @__PURE__ */ b({
	__name: "SecurityActivity",
	setup(t) {
		let { t: n } = B(), a = T(null), s = T([]), { data: c, pending: l, failed: u, status: d } = r(async (e) => o(await e.GET("/me/security-events", { params: { query: {
			per_page: 50,
			...a.value ? { cursor: a.value } : {}
		} } })), a);
		function p() {
			let e = c.value?.meta?.next_cursor;
			e && (s.value = [...s.value, a.value], a.value = e);
		}
		function b() {
			a.value = s.value.at(-1) ?? null, s.value = s.value.slice(0, -1);
		}
		return (t, r) => {
			let a = N, o = P;
			return C(), m(o, { "data-testid": "guardian-security-activity" }, {
				header: k(() => [_("h2", W, D(O(n)("guardian.security.activity.title")), 1)]),
				default: k(() => [y(e, {
					ready: !O(l) && O(c) !== null,
					failed: O(u),
					status: O(d),
					compact: ""
				}, {
					default: k(() => [_("ul", G, [(C(!0), g(f, null, E(O(c)?.data ?? [], (e) => (C(), g("li", {
						key: e.id,
						class: "flex flex-wrap justify-between gap-2 py-2",
						"data-testid": `guardian-activity-${e.id}`
					}, [_("span", q, D(e.type), 1), _("span", J, D(e.ip ?? "—") + " · " + D(O(i)(e.occurred_at)), 1)], 8, K))), 128)), (O(c)?.data ?? []).length === 0 ? (C(), g("li", Y, D(O(n)("guardian.security.activity.none")), 1)) : h("", !0)]), _("div", X, [O(s).length > 0 ? (C(), m(a, {
						key: 0,
						size: "xs",
						color: "neutral",
						variant: "soft",
						"data-testid": "guardian-activity-newer",
						onClick: b
					}, {
						default: k(() => [v(D(O(n)("guardian.security.activity.newer")), 1)]),
						_: 1
					})) : h("", !0), O(c)?.meta?.next_cursor ? (C(), m(a, {
						key: 1,
						size: "xs",
						color: "neutral",
						variant: "soft",
						"data-testid": "guardian-activity-older",
						onClick: p
					}, {
						default: k(() => [v(D(O(n)("guardian.security.activity.older")), 1)]),
						_: 1
					})) : h("", !0)])]),
					_: 1
				}, 8, [
					"ready",
					"failed",
					"status"
				])]),
				_: 1
			});
		};
	}
}), Q = { class: "font-semibold" }, $ = { class: "space-y-4" }, ne = {
	key: 0,
	class: "text-sm text-muted",
	"data-testid": "guardian-approvals-none"
}, re = {
	key: 1,
	class: "divide-y divide-default text-sm"
}, ie = ["data-testid"], ae = { class: "font-medium" }, oe = { class: "grid grid-cols-[auto_1fr] gap-x-3 text-muted" }, se = { class: "text-xs text-muted" }, ce = ["data-testid", "onSubmit"], le = ["data-testid"], ue = /* @__PURE__ */ b({
	__name: "SecurityApprovals",
	setup(t) {
		let { t: a } = B(), c = n(), l = n(), u = w({}), d = T(null), { client: p, data: b, pending: x, failed: S, status: j, reload: M } = r(async (e) => o(await e.GET("/me/approvals", { params: { query: { status: "pending" } } })).data);
		function F(e) {
			return Object.entries(e.summary);
		}
		async function I(e) {
			let t = (u[e.id] ?? "").trim();
			p && t !== "" && (d.value = e.id, await c.run(async () => o(await p.POST("/approvals/{approval}/approve", {
				params: { path: { approval: e.id } },
				body: { code: t }
			}))) && (u[e.id] = "", await M()));
		}
		async function L(e) {
			p && window.confirm(a("guardian.security.approvals.confirm_deny", { title: e.title })) && await l.run(async () => o(await p.POST("/approvals/{approval}/deny", { params: { path: { approval: e.id } } }))) && await M();
		}
		return (t, n) => {
			let r = z, o = N, p = P;
			return C(), m(p, { "data-testid": "guardian-security-approvals" }, {
				header: k(() => [_("h2", Q, D(O(a)("guardian.security.approvals.title")), 1)]),
				default: k(() => [y(e, {
					ready: !O(x) && O(b) !== null,
					failed: O(S),
					status: O(j),
					compact: ""
				}, {
					default: k(() => [_("div", $, [
						y(s, { action: O(c) }, null, 8, ["action"]),
						y(s, { action: O(l) }, null, 8, ["action"]),
						(O(b) ?? []).length === 0 ? (C(), g("p", ne, D(O(a)("guardian.security.approvals.none")), 1)) : (C(), g("ul", re, [(C(!0), g(f, null, E(O(b) ?? [], (e) => (C(), g("li", {
							key: e.id,
							class: "space-y-2 py-3",
							"data-testid": `guardian-approval-${e.id}`
						}, [
							_("p", ae, D(e.title), 1),
							_("dl", oe, [(C(!0), g(f, null, E(F(e), ([e, t]) => (C(), g(f, { key: e }, [_("dt", null, D(e), 1), _("dd", null, D(t), 1)], 64))), 128))]),
							_("p", se, D(e.destination ? O(a)("guardian.security.approvals.sent_to", { destination: e.destination }) : O(a)("guardian.security.approvals.by_method", { method: e.method ?? "" })) + " · " + D(O(a)("guardian.security.approvals.expires", { date: O(i)(e.expires_at) })), 1),
							_("form", {
								class: "flex flex-wrap items-center gap-2",
								"data-testid": `guardian-approval-form-${e.id}`,
								onSubmit: A((t) => I(e), ["prevent"])
							}, [
								y(r, {
									modelValue: O(u)[e.id],
									"onUpdate:modelValue": (t) => O(u)[e.id] = t,
									inputmode: "numeric",
									autocomplete: "one-time-code",
									placeholder: O(a)("guardian.security.approvals.code"),
									class: "w-36",
									"data-testid": `guardian-approval-code-${e.id}`
								}, null, 8, [
									"modelValue",
									"onUpdate:modelValue",
									"placeholder",
									"data-testid"
								]),
								y(o, {
									type: "submit",
									size: "sm",
									icon: "i-lucide-check",
									loading: O(c).busy.value,
									"data-testid": `guardian-approval-approve-${e.id}`
								}, {
									default: k(() => [v(D(O(a)("guardian.security.approvals.approve")), 1)]),
									_: 1
								}, 8, ["loading", "data-testid"]),
								y(o, {
									size: "sm",
									color: "error",
									variant: "ghost",
									icon: "i-lucide-x",
									"data-testid": `guardian-approval-deny-${e.id}`,
									onClick: (t) => L(e)
								}, {
									default: k(() => [v(D(O(a)("guardian.security.approvals.deny")), 1)]),
									_: 1
								}, 8, ["data-testid", "onClick"])
							], 40, ce),
							O(c).errors.value.code?.[0] && O(d) === e.id ? (C(), g("p", {
								key: 0,
								class: "text-sm text-error",
								"data-testid": `guardian-approval-error-${e.id}`
							}, D(O(c).errors.value.code[0]), 9, le)) : h("", !0)
						], 8, ie))), 128))]))
					])]),
					_: 1
				}, 8, [
					"ready",
					"failed",
					"status"
				])]),
				_: 1
			});
		};
	}
}), de = { class: "font-semibold" }, fe = { class: "space-y-4" }, pe = { class: "divide-y divide-default text-sm" }, me = ["data-testid"], he = { class: "text-muted" }, ge = {
	key: 0,
	class: "py-2 text-muted",
	"data-testid": "guardian-connected-apps-none"
}, _e = /* @__PURE__ */ b({
	__name: "SecurityConnectedApps",
	setup(t) {
		let { t: a } = B(), c = n(), { client: l, data: u, pending: d, failed: p, status: b, reload: x } = r(async (e) => o(await e.GET("/oauth/grants")).data);
		function S(e) {
			return typeof e.client_name == "string" && e.client_name !== "" ? e.client_name : a("guardian.security.connected_apps.unnamed");
		}
		async function w(e) {
			l && window.confirm(a("guardian.security.connected_apps.confirm_disconnect", { name: S(e) })) && await c.run(async () => o(await l.DELETE("/oauth/grants/{grant}", { params: { path: { grant: e.id } } }))) && await x();
		}
		return (t, n) => {
			let r = N, o = P;
			return C(), m(o, { "data-testid": "guardian-security-connected-apps" }, {
				header: k(() => [_("h2", de, D(O(a)("guardian.security.connected_apps.title")), 1)]),
				default: k(() => [y(e, {
					ready: !O(d) && O(u) !== null,
					failed: O(p),
					status: O(b),
					compact: ""
				}, {
					default: k(() => [_("div", fe, [y(s, { action: O(c) }, null, 8, ["action"]), _("ul", pe, [(C(!0), g(f, null, E(O(u) ?? [], (e) => (C(), g("li", {
						key: e.id,
						class: "flex flex-wrap items-center justify-between gap-2 py-2",
						"data-testid": `guardian-connected-app-${e.id}`
					}, [_("span", null, [_("strong", null, D(S(e)), 1), _("span", he, " · " + D(e.scopes.length > 0 ? O(a)("guardian.security.connected_apps.scopes", { scopes: e.scopes.join(", ") }) : O(a)("guardian.security.connected_apps.no_scopes")) + " · " + D(O(a)("guardian.security.connected_apps.approved", { date: O(i)(e.last_approved_at) })), 1)]), y(r, {
						size: "xs",
						color: "error",
						variant: "ghost",
						icon: "i-lucide-unplug",
						"data-testid": `guardian-connected-app-revoke-${e.id}`,
						onClick: (t) => w(e)
					}, {
						default: k(() => [v(D(O(a)("guardian.security.connected_apps.disconnect")), 1)]),
						_: 1
					}, 8, ["data-testid", "onClick"])], 8, me))), 128)), (O(u) ?? []).length === 0 ? (C(), g("li", ge, D(O(a)("guardian.security.connected_apps.none")), 1)) : h("", !0)])])]),
					_: 1
				}, 8, [
					"ready",
					"failed",
					"status"
				])]),
				_: 1
			});
		};
	}
}), ve = { class: "font-semibold" }, ye = { class: "divide-y divide-default text-sm" }, be = ["data-testid"], xe = { class: "text-muted" }, Se = {
	key: 0,
	class: "py-2 text-muted"
}, Ce = /* @__PURE__ */ b({
	__name: "SecurityDevices",
	setup(t) {
		let { t: a } = B(), c = n(), { client: l, data: u, pending: d, failed: p, status: b, reload: x } = r(async (e) => o(await e.GET("/devices", { params: { query: { per_page: 50 } } })).data);
		async function S(e) {
			l && window.confirm(a("guardian.security.devices.confirm_forget")) && await c.run(async () => o(await l.DELETE("/devices/{device}", { params: { path: { device: e.id } } }))) && await x();
		}
		return (t, n) => {
			let r = N, o = P;
			return C(), m(o, { "data-testid": "guardian-security-devices" }, {
				header: k(() => [_("h2", ve, D(O(a)("guardian.security.devices.title")), 1)]),
				default: k(() => [y(e, {
					ready: !O(d) && O(u) !== null,
					failed: O(p),
					status: O(b),
					compact: ""
				}, {
					default: k(() => [y(s, { action: O(c) }, null, 8, ["action"]), _("ul", ye, [(C(!0), g(f, null, E(O(u) ?? [], (e) => (C(), g("li", {
						key: e.id,
						class: "flex flex-wrap items-center justify-between gap-2 py-2",
						"data-testid": `guardian-device-${e.id}`
					}, [_("span", null, [_("strong", null, D(e.name ?? O(a)("guardian.security.devices.unnamed")), 1), _("span", xe, " · " + D(e.last_ip ?? "—") + " · " + D(O(i)(e.last_seen_at)), 1)]), y(r, {
						size: "xs",
						color: "error",
						variant: "ghost",
						icon: "i-lucide-trash-2",
						"data-testid": `guardian-device-forget-${e.id}`,
						onClick: (t) => S(e)
					}, {
						default: k(() => [v(D(O(a)("guardian.security.devices.forget")), 1)]),
						_: 1
					}, 8, ["data-testid", "onClick"])], 8, be))), 128)), (O(u) ?? []).length === 0 ? (C(), g("li", Se, D(O(a)("guardian.security.devices.none")), 1)) : h("", !0)])]),
					_: 1
				}, 8, [
					"ready",
					"failed",
					"status"
				])]),
				_: 1
			});
		};
	}
}), we = { class: "font-semibold" }, Te = { class: "space-y-3" }, Ee = { class: "divide-y divide-default text-sm" }, De = ["data-testid"], Oe = { class: "text-muted" }, ke = { class: "flex flex-wrap items-center gap-3" }, Ae = /* @__PURE__ */ b({
	__name: "SecuritySessions",
	setup(t) {
		let { t: c } = B(), l = n(), u = T(!1), d = T(null), { client: p, data: b, pending: S, failed: w, status: A, reload: I } = r(async (e) => o(await e.GET("/sessions", { params: { query: { per_page: 50 } } })).data);
		async function L(e) {
			p && window.confirm(c("guardian.security.sessions.confirm_revoke")) && await l.run(async () => o(await p.DELETE("/sessions/{session}", { params: { path: { session: e.id } } }))) && await I();
		}
		async function R() {
			if (!p || !window.confirm(c(u.value ? "guardian.security.sessions.confirm_others_tokens" : "guardian.security.sessions.confirm_others"))) return;
			d.value = null;
			let e = [];
			await l.run(async () => {
				e.push(o(await p.DELETE("/sessions/others", u.value ? { body: a({ tokens: !0 }) } : {})));
			}) && e[0] && (d.value = c("guardian.security.sessions.revoked", {
				count: e[0].revoked,
				tokens: e[0].tokens_revoked ?? 0
			}), await I());
		}
		return (t, n) => {
			let r = j, a = M, o = N, p = F, T = P;
			return C(), m(T, { "data-testid": "guardian-security-sessions" }, {
				header: k(() => [_("h2", we, D(O(c)("guardian.security.sessions.title")), 1)]),
				default: k(() => [y(e, {
					ready: !O(S) && O(b) !== null,
					failed: O(w),
					status: O(A),
					compact: ""
				}, {
					default: k(() => [_("div", Te, [
						O(d) ? (C(), m(r, {
							key: 0,
							color: "success",
							variant: "subtle",
							title: O(d),
							"data-testid": "guardian-sessions-notice"
						}, null, 8, ["title"])) : h("", !0),
						y(s, { action: O(l) }, null, 8, ["action"]),
						_("ul", Ee, [(C(!0), g(f, null, E(O(b) ?? [], (e) => (C(), g("li", {
							key: e.id,
							class: "flex flex-wrap items-center justify-between gap-2 py-2",
							"data-testid": `guardian-session-${e.id}`
						}, [_("span", null, [
							_("strong", null, D(e.device_name ?? e.user_agent ?? O(c)("guardian.security.sessions.unknown")), 1),
							_("span", Oe, " · " + D(e.ip ?? "—") + " · " + D(O(i)(e.last_active_at)), 1),
							e.current ? (C(), m(a, {
								key: 0,
								color: "primary",
								variant: "subtle",
								class: "ml-2",
								"data-testid": "guardian-session-current"
							}, {
								default: k(() => [v(D(O(c)("guardian.security.sessions.current")), 1)]),
								_: 1
							})) : h("", !0)
						]), e.current ? h("", !0) : (C(), m(o, {
							key: 0,
							size: "xs",
							color: "error",
							variant: "ghost",
							icon: "i-lucide-log-out",
							"data-testid": `guardian-session-revoke-${e.id}`,
							onClick: (t) => L(e)
						}, {
							default: k(() => [v(D(O(c)("guardian.security.sessions.revoke")), 1)]),
							_: 1
						}, 8, ["data-testid", "onClick"]))], 8, De))), 128))]),
						_("div", ke, [y(p, {
							modelValue: O(u),
							"onUpdate:modelValue": n[0] ||= (e) => x(u) ? u.value = e : null,
							label: O(c)("guardian.security.sessions.also_tokens"),
							"data-testid": "guardian-sessions-also-tokens"
						}, null, 8, ["modelValue", "label"]), y(o, {
							color: "error",
							variant: "soft",
							icon: "i-lucide-log-out",
							loading: O(l).busy.value,
							"data-testid": "guardian-sessions-others",
							onClick: R
						}, {
							default: k(() => [v(D(O(c)("guardian.security.sessions.others")), 1)]),
							_: 1
						}, 8, ["loading"])])
					])]),
					_: 1
				}, 8, [
					"ready",
					"failed",
					"status"
				])]),
				_: 1
			});
		};
	}
}), je = { class: "font-semibold" }, Me = { class: "space-y-4" }, Ne = {
	class: "break-all font-mono",
	"data-testid": "guardian-token-plain-value"
}, Pe = { class: "divide-y divide-default text-sm" }, Fe = ["data-testid"], Ie = { class: "text-muted" }, Le = {
	key: 0,
	class: "py-2 text-muted"
}, Re = { class: "flex flex-wrap gap-3" }, ze = /* @__PURE__ */ b({
	__name: "SecurityTokens",
	props: {
		abilities: {},
		maxDays: {}
	},
	setup(c) {
		let l = c, { t: u } = B(), d = n(), b = n(), x = w({
			name: "",
			abilities: [...l.abilities],
			expires: ""
		}), M = T(null), I = T(!1), L = T(null), V = p(() => ee(l.maxDays)), { client: H, data: U, pending: W, failed: G, status: K, reload: q } = r(async (e) => o(await e.GET("/tokens")).data), J = p(() => G.value && K.value === 501);
		function Y(e, n) {
			x.abilities = t(x.abilities, e, n);
		}
		async function X() {
			if (L.value = null, !H) return;
			if (x.expires && V.value && x.expires > V.value) {
				L.value = u("guardian.security.tokens.expiry_too_late", { days: l.maxDays ?? 0 });
				return;
			}
			let e = null;
			await d.run(async () => {
				e = o(await H.POST("/tokens", { body: a({
					name: x.name.trim(),
					abilities: x.abilities,
					expires_at: x.expires ? te(x.expires) : null
				}) })).plain_text_token;
			}) && (M.value = e, I.value = !1, x.name = "", x.expires = "", await q());
		}
		async function Z() {
			M.value && (await navigator.clipboard?.writeText(M.value), I.value = !0);
		}
		async function Q(e) {
			H && window.confirm(u("guardian.security.tokens.confirm_revoke", { name: e.name })) && await b.run(async () => o(await H.DELETE("/tokens/{token}", { params: { path: { token: e.id } } }))) && await q();
		}
		function $() {
			M.value = null;
		}
		return S($), (t, n) => {
			let r = j, a = N, o = z, l = R, p = F, S = P;
			return C(), m(S, { "data-testid": "guardian-security-tokens" }, {
				header: k(() => [_("h2", je, D(O(u)("guardian.security.tokens.title")), 1)]),
				default: k(() => [O(J) ? (C(), m(r, {
					key: 0,
					color: "neutral",
					variant: "subtle",
					icon: "i-lucide-key-round",
					title: O(u)("guardian.security.tokens.not_enabled"),
					"data-testid": "guardian-tokens-disabled"
				}, null, 8, ["title"])) : (C(), m(e, {
					key: 1,
					ready: !O(W) && O(U) !== null,
					failed: O(G),
					status: O(K),
					compact: ""
				}, {
					default: k(() => [_("div", Me, [
						O(M) ? (C(), m(r, {
							key: 0,
							color: "success",
							variant: "subtle",
							title: O(u)("guardian.security.tokens.plain_once"),
							"data-testid": "guardian-token-plain"
						}, {
							description: k(() => [_("code", Ne, D(O(M)), 1)]),
							actions: k(() => [y(a, {
								size: "xs",
								icon: "i-lucide-copy",
								color: "neutral",
								variant: "soft",
								"data-testid": "guardian-token-copy",
								onClick: Z
							}, {
								default: k(() => [v(D(O(I) ? O(u)("guardian.security.tokens.copied") : O(u)("guardian.security.tokens.copy")), 1)]),
								_: 1
							}), y(a, {
								size: "xs",
								color: "neutral",
								variant: "ghost",
								"data-testid": "guardian-token-hide",
								onClick: $
							}, {
								default: k(() => [v(D(O(u)("guardian.security.tokens.done")), 1)]),
								_: 1
							})]),
							_: 1
						}, 8, ["title"])) : h("", !0),
						y(s, { action: O(b) }, null, 8, ["action"]),
						_("ul", Pe, [(C(!0), g(f, null, E(O(U) ?? [], (e) => (C(), g("li", {
							key: e.id,
							class: "flex flex-wrap items-center justify-between gap-2 py-2",
							"data-testid": `guardian-token-${e.id}`
						}, [_("span", null, [_("strong", null, D(e.name), 1), _("span", Ie, " · " + D(e.abilities.join(", ")) + " · " + D(e.expires_at ? O(u)("guardian.security.tokens.expires", { date: O(i)(e.expires_at) }) : O(u)("guardian.security.tokens.no_expiry")), 1)]), y(a, {
							size: "xs",
							color: "error",
							variant: "ghost",
							icon: "i-lucide-trash-2",
							"data-testid": `guardian-token-revoke-${e.id}`,
							onClick: (t) => Q(e)
						}, {
							default: k(() => [v(D(O(u)("guardian.security.tokens.revoke")), 1)]),
							_: 1
						}, 8, ["data-testid", "onClick"])], 8, Fe))), 128)), (O(U) ?? []).length === 0 ? (C(), g("li", Le, D(O(u)("guardian.security.tokens.none")), 1)) : h("", !0)]),
						y(s, { action: O(d) }, null, 8, ["action"]),
						_("form", {
							class: "space-y-3",
							"data-testid": "guardian-token-form",
							onSubmit: A(X, ["prevent"])
						}, [
							y(l, {
								label: O(u)("guardian.security.tokens.name"),
								error: O(d).error("name"),
								required: ""
							}, {
								default: k(() => [y(o, {
									modelValue: O(x).name,
									"onUpdate:modelValue": n[0] ||= (e) => O(x).name = e,
									"data-testid": "guardian-token-name"
								}, null, 8, ["modelValue"])]),
								_: 1
							}, 8, ["label", "error"]),
							y(l, {
								label: O(u)("guardian.security.tokens.abilities"),
								error: O(d).error("abilities")
							}, {
								default: k(() => [_("div", Re, [(C(!0), g(f, null, E(c.abilities, (e) => (C(), m(p, {
									key: e,
									"model-value": O(x).abilities.includes(e),
									label: e === "*" ? O(u)("guardian.security.tokens.every_ability") : e,
									"data-testid": `guardian-token-ability-${e}`,
									"onUpdate:modelValue": (t) => Y(e, t)
								}, null, 8, [
									"model-value",
									"label",
									"data-testid",
									"onUpdate:modelValue"
								]))), 128))])]),
								_: 1
							}, 8, ["label", "error"]),
							y(l, {
								label: O(u)("guardian.security.tokens.expires_at"),
								hint: O(V) ? O(u)("guardian.security.tokens.expiry_hint", { date: O(V) }) : void 0,
								error: O(L) ?? O(d).error("expires_at")
							}, {
								default: k(() => [y(o, {
									modelValue: O(x).expires,
									"onUpdate:modelValue": n[1] ||= (e) => O(x).expires = e,
									type: "date",
									max: O(V) ?? void 0,
									"data-testid": "guardian-token-expires"
								}, null, 8, ["modelValue", "max"])]),
								_: 1
							}, 8, [
								"label",
								"hint",
								"error"
							]),
							y(a, {
								type: "submit",
								icon: "i-lucide-plus",
								loading: O(d).busy.value,
								"data-testid": "guardian-token-submit"
							}, {
								default: k(() => [v(D(O(u)("guardian.security.tokens.issue")), 1)]),
								_: 1
							}, 8, ["loading"])
						], 32)
					])]),
					_: 1
				}, 8, [
					"ready",
					"failed",
					"status"
				]))]),
				_: 1
			});
		};
	}
}), Be = { class: "font-semibold" }, Ve = {
	key: 0,
	class: "space-y-4"
}, He = { class: "flex flex-wrap items-center gap-2 text-sm" }, Ue = { key: 0 }, We = {
	key: 1,
	"data-testid": "guardian-security-two-factor-deadline"
}, Ge = /* @__PURE__ */ b({
	__name: "SecurityTwoFactor",
	setup(t) {
		let { t: n } = B(), { client: a, data: s, pending: l, failed: u, status: d, reload: f } = r(async (e) => o(await e.GET("/two-factor")).data);
		return (t, r) => {
			let o = M, p = P;
			return C(), m(p, { "data-testid": "guardian-security-two-factor" }, {
				header: k(() => [_("h2", Be, D(O(n)("guardian.security.two_factor.title")), 1)]),
				default: k(() => [y(e, {
					ready: !O(l) && O(s) !== null,
					failed: O(u),
					status: O(d),
					compact: ""
				}, {
					default: k(() => [O(s) && O(a) ? (C(), g("div", Ve, [_("div", He, [
						y(o, {
							color: O(s).enabled ? "success" : "neutral",
							variant: "subtle",
							"data-testid": "guardian-security-two-factor-state"
						}, {
							default: k(() => [v(D(O(s).enabled ? O(n)("guardian.security.two_factor.on") : O(n)("guardian.security.two_factor.off")), 1)]),
							_: 1
						}, 8, ["color"]),
						O(s).required ? (C(), g("span", Ue, D(O(n)("guardian.security.two_factor.required")), 1)) : h("", !0),
						O(s).enrolment_deadline ? (C(), g("span", We, D(O(n)("guardian.security.two_factor.deadline", { deadline: O(i)(O(s).enrolment_deadline) ?? O(s).enrolment_deadline })), 1)) : h("", !0)
					]), y(c, {
						client: O(a),
						status: O(s),
						onChanged: O(f)
					}, null, 8, [
						"client",
						"status",
						"onChanged"
					])])) : h("", !0)]),
					_: 1
				}, 8, [
					"ready",
					"failed",
					"status"
				])]),
				_: 1
			});
		};
	}
}), Ke = { class: "grid gap-4 lg:grid-cols-2" }, qe = { class: "lg:col-span-2" }, Je = { class: "lg:col-span-2" }, Ye = {
	key: 0,
	class: "lg:col-span-2"
}, Xe = { class: "lg:col-span-2" }, Ze = { class: "lg:col-span-2" }, Qe = /* @__PURE__ */ b({
	__name: "index",
	setup(e) {
		let { t } = B();
		d({ title: () => t("guardian.security.title") });
		let { data: n, status: r } = u("guardian.security"), i = p(() => r.value === "success" || r.value === "error"), a = p(() => H(n.value?.data.options));
		return (e, n) => {
			let r = I, o = l, s = L;
			return C(), m(s, null, {
				header: k(() => [y(r, { title: O(t)("guardian.security.title") }, null, 8, ["title"])]),
				body: k(() => [y(o, { "screen-key": "guardian.security" }, {
					default: k(() => [_("div", Ke, [
						_("div", qe, [y(ue)]),
						_("div", Je, [y(Ge)]),
						y(Ae),
						y(Ce),
						O(i) ? (C(), g("div", Ye, [(C(), m(ze, {
							key: O(a).tokenAbilities.join("|"),
							abilities: O(a).tokenAbilities,
							"max-days": O(a).tokenMaxLifetimeDays
						}, null, 8, ["abilities", "max-days"]))])) : h("", !0),
						_("div", Xe, [y(_e)]),
						_("div", Ze, [y(Z)])
					])]),
					_: 1
				})]),
				_: 1
			});
		};
	}
});
export { Qe as default };
