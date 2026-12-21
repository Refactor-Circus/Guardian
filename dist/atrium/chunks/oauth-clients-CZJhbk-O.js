import { t as e } from "./GuardianErrors-mhgGBfyk.js";
import { t } from "./GuardianState-DytBr9ih.js";
import { d as n, f as r, o as i } from "./guardian-BXKFb2X7.js";
import { AtriumIntegrationScreen as a, AtriumState as o, useHead as s } from "@refactor-circus/atrium";
import { computed as c, createBlock as l, createCommentVNode as u, createElementBlock as d, createElementVNode as f, createTextVNode as p, createVNode as m, defineComponent as h, openBlock as g, toDisplayString as _, unref as v, withCtx as y } from "vue";
import { UBadge as b, UButton as x, UDashboardNavbar as S, UDashboardPanel as C, UTable as w } from "@refactor-circus/atrium/ui";
import { useI18n as T } from "vue-i18n";
// src/pages/oauth-clients/index.vue?vue&type=script&setup=true&lang.ts
var E = {
	class: "space-y-4",
	"data-testid": "guardian-oauth-clients"
}, D = { class: "space-y-4" }, O = ["data-testid"], k = { class: "text-muted" }, A = { key: 1 }, j = /* @__PURE__ */ h({
	__name: "index",
	setup(h) {
		let { t: j } = T(), M = n();
		s({ title: () => j("guardian.admin.oauth_clients.title") });
		let { client: N, data: P, pending: F, failed: I, status: L, reload: R } = r(async (e) => i(await e.GET("/oauth/clients"))), z = c(() => P.value?.data ?? []), B = c(() => [
			{
				id: "name",
				header: j("guardian.admin.oauth_clients.fields.name")
			},
			{
				id: "id",
				header: j("guardian.admin.oauth_clients.fields.id"),
				meta: { class: { td: "font-mono text-xs" } }
			},
			{
				id: "scopes",
				header: j("guardian.admin.oauth_clients.fields.scopes")
			},
			{
				id: "registration",
				header: j("guardian.admin.oauth_clients.fields.registration"),
				meta: { class: { td: "text-muted" } }
			},
			{
				id: "status",
				header: j("guardian.admin.oauth_clients.fields.status")
			},
			{
				id: "actions",
				meta: { class: { td: "text-right" } }
			}
		]), V = [
			"staff",
			"dynamic",
			"metadata_document",
			"adopted"
		];
		function H(e) {
			let t = V.find((t) => t === e.registration_method) ?? "none";
			return j(`guardian.admin.oauth_clients.registration.${t}`);
		}
		async function U(e) {
			N && window.confirm(j("guardian.admin.oauth_clients.confirm_revoke", { name: e.name })) && await M.run(async () => i(await N.DELETE("/oauth/clients/{client}", { params: { path: { client: e.id } } }))) && await R();
		}
		return (n, r) => {
			let i = S, s = b, c = x, h = o, T = w, N = a, R = C;
			return g(), l(R, null, {
				header: y(() => [m(i, { title: v(j)("guardian.admin.oauth_clients.title") }, null, 8, ["title"])]),
				body: y(() => [m(N, { "screen-key": "guardian.oauth-clients" }, {
					default: y(() => [f("div", E, [m(t, {
						ready: !v(F) && v(P) !== null,
						failed: v(I),
						status: v(L)
					}, {
						default: y(() => [f("div", D, [m(e, {
							action: v(M),
							testid: "guardian-oauth-client-revoke"
						}, null, 8, ["action"]), m(T, {
							data: v(z),
							columns: v(B),
							"data-testid": "guardian-oauth-clients-table"
						}, {
							"name-cell": y(({ row: e }) => [f("span", { "data-testid": `guardian-oauth-client-${e.original.id}` }, _(e.original.name), 9, O), f("span", k, " · " + _(e.original.confidential ? v(j)("guardian.admin.oauth_clients.confidential") : v(j)("guardian.admin.oauth_clients.public")), 1)]),
							"id-cell": y(({ row: e }) => [p(_(e.original.id), 1)]),
							"scopes-cell": y(({ row: e }) => [e.original.scopes === null ? (g(), l(s, {
								key: 0,
								color: "warning",
								variant: "subtle",
								title: v(j)("guardian.admin.oauth_clients.unprofiled_hint"),
								"data-testid": `guardian-oauth-client-unprofiled-${e.original.id}`
							}, {
								default: y(() => [p(_(v(j)("guardian.admin.oauth_clients.unprofiled")), 1)]),
								_: 1
							}, 8, ["title", "data-testid"])) : (g(), d("span", A, _(e.original.scopes.length > 0 ? e.original.scopes.join(", ") : v(j)("guardian.admin.oauth_clients.no_scopes")), 1))]),
							"registration-cell": y(({ row: e }) => [p(_(H(e.original)), 1)]),
							"status-cell": y(({ row: e }) => [e.original.revoked ? (g(), l(s, {
								key: 0,
								color: "error",
								variant: "subtle",
								"data-testid": `guardian-oauth-client-revoked-${e.original.id}`
							}, {
								default: y(() => [p(_(v(j)("guardian.admin.oauth_clients.revoked")), 1)]),
								_: 1
							}, 8, ["data-testid"])) : u("", !0)]),
							"actions-cell": y(({ row: e }) => [e.original.revoked ? u("", !0) : (g(), l(c, {
								key: 0,
								size: "xs",
								color: "error",
								variant: "ghost",
								icon: "i-lucide-ban",
								"data-testid": `guardian-oauth-client-revoke-${e.original.id}`,
								onClick: (t) => U(e.original)
							}, {
								default: y(() => [p(_(v(j)("guardian.admin.oauth_clients.revoke")), 1)]),
								_: 1
							}, 8, ["data-testid", "onClick"]))]),
							empty: y(() => [m(h, {
								compact: "",
								title: v(j)("guardian.admin.oauth_clients.empty"),
								"data-testid": "guardian-oauth-clients-empty"
							}, null, 8, ["title"])]),
							_: 1
						}, 8, ["data", "columns"])])]),
						_: 1
					}, 8, [
						"ready",
						"failed",
						"status"
					])])]),
					_: 1
				})]),
				_: 1
			});
		};
	}
});
export { j as default };
