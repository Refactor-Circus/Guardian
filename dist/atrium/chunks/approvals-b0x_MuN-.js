import { t as e } from "./GuardianPager-DnfHQ8Kk.js";
import { i as t } from "./access-Ea_ryMId.js";
import { t as n } from "./admin-CHqsLXw3.js";
import { t as r } from "./GuardianState-DytBr9ih.js";
import { f as i, i as a, o } from "./guardian-BXKFb2X7.js";
import { AtriumIntegrationScreen as s, AtriumSelect as c, AtriumState as l, useHead as u } from "@refactor-circus/atrium";
import { computed as d, createBlock as f, createCommentVNode as p, createElementBlock as m, createElementVNode as h, createTextVNode as g, createVNode as _, defineComponent as v, isRef as y, openBlock as b, ref as x, toDisplayString as S, unref as C, watch as w, withCtx as T } from "vue";
import { UBadge as E, UDashboardNavbar as D, UDashboardPanel as O, UFormField as k, UTable as A } from "@refactor-circus/atrium/ui";
import { useI18n as j } from "vue-i18n";
// src/pages/approvals/index.vue?vue&type=script&setup=true&lang.ts
var M = {
	class: "space-y-4",
	"data-testid": "guardian-approvals"
}, N = { class: "space-y-4" }, P = ["data-testid"], F = { class: "font-medium" }, I = { class: "text-xs text-muted" }, L = {
	key: 0,
	class: "text-xs text-muted"
}, R = {
	key: 0,
	class: "text-xs text-muted"
}, z = /* @__PURE__ */ v({
	__name: "index",
	setup(v) {
		let { t: z } = j();
		u({ title: () => z("guardian.admin.approvals.title") });
		let B = x(1), V = x(""), H = d(() => ({
			per_page: 25,
			...V.value === "" ? {} : { status: V.value },
			...B.value > 1 ? { page: B.value } : {}
		})), { data: U, pending: W, failed: G, status: K } = i(async (e) => o(await e.GET("/approvals", { params: { query: H.value } })), H), q = d(() => U.value?.data ?? []), J = d(() => t(U.value)), Y = d(() => n.map((e) => ({
			label: z(`guardian.admin.approvals.statuses.${e}`),
			value: e
		}))), X = d(() => [
			{
				id: "title",
				header: z("guardian.admin.approvals.fields.title")
			},
			{
				id: "holder",
				header: z("guardian.admin.approvals.fields.holder")
			},
			{
				id: "method",
				header: z("guardian.admin.approvals.fields.method")
			},
			{
				id: "status",
				header: z("guardian.admin.approvals.fields.status")
			},
			{
				id: "created_at",
				header: z("guardian.admin.approvals.fields.created_at"),
				meta: { class: { td: "text-muted" } }
			}
		]);
		function Z(e) {
			return Object.entries(e.summary).map(([e, t]) => `${e}: ${t}`).join(" · ");
		}
		function Q(e) {
			return e === "consumed" || e === "approved" ? "success" : e === "denied" || e === "bypassed" ? "error" : e === "pending" ? "warning" : "neutral";
		}
		w(V, () => {
			B.value = 1;
		});
		function $(e) {
			B.value = e;
		}
		return (t, n) => {
			let i = D, o = c, u = k, d = E, v = l, x = A, w = s, j = O;
			return b(), f(j, null, {
				header: T(() => [_(i, { title: C(z)("guardian.admin.approvals.title") }, null, 8, ["title"])]),
				body: T(() => [_(w, { "screen-key": "guardian.approvals" }, {
					default: T(() => [h("div", M, [_(u, { label: C(z)("guardian.admin.approvals.fields.status") }, {
						default: T(() => [_(o, {
							modelValue: C(V),
							"onUpdate:modelValue": n[0] ||= (e) => y(V) ? V.value = e : null,
							items: C(Y),
							blank: C(z)("guardian.admin.approvals.any_status"),
							class: "w-48",
							"data-testid": "guardian-approvals-status"
						}, null, 8, [
							"modelValue",
							"items",
							"blank"
						])]),
						_: 1
					}, 8, ["label"]), _(r, {
						ready: !C(W) && C(U) !== null,
						failed: C(G),
						status: C(K)
					}, {
						default: T(() => [h("div", N, [_(x, {
							data: C(q),
							columns: C(X),
							"data-testid": "guardian-approvals-table"
						}, {
							"title-cell": T(({ row: e }) => [h("div", { "data-testid": `guardian-approval-${e.original.id}` }, [h("p", F, S(e.original.title), 1), h("p", I, S(e.original.action) + " — " + S(Z(e.original)), 1)], 8, P)]),
							"holder-cell": T(({ row: e }) => [h("span", null, S(e.original.holder_id), 1), e.original.actor_id ? (b(), m("span", L, " (" + S(C(z)("guardian.admin.approvals.asked_by", { actor: e.original.actor_id })) + ")", 1)) : p("", !0)]),
							"method-cell": T(({ row: e }) => [g(S(e.original.method ?? "—"), 1), e.original.destination ? (b(), m("span", R, S(e.original.destination), 1)) : p("", !0)]),
							"status-cell": T(({ row: e }) => [_(d, {
								color: Q(e.original.status),
								variant: "subtle",
								"data-testid": `guardian-approval-status-${e.original.id}`
							}, {
								default: T(() => [g(S(C(z)(`guardian.admin.approvals.statuses.${e.original.status}`)), 1)]),
								_: 2
							}, 1032, ["color", "data-testid"])]),
							"created_at-cell": T(({ row: e }) => [g(S(C(a)(e.original.created_at)), 1)]),
							empty: T(() => [_(v, {
								compact: "",
								title: C(z)("guardian.admin.approvals.empty"),
								"data-testid": "guardian-approvals-empty"
							}, null, 8, ["title"])]),
							_: 1
						}, 8, ["data", "columns"]), _(e, {
							current: C(J).current,
							last: C(J).last,
							testid: "guardian-approvals",
							onGo: $
						}, null, 8, ["current", "last"])])]),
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
export { z as default };
