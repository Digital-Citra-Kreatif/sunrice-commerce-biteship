const j = globalThis.Sunrice;
if (!j) throw new Error("[sunrice] This bundle needs the Sunrice admin panel (window.Sunrice is missing).");
const e = j.modules["react/jsx-runtime"], x = globalThis.Sunrice;
if (!x) throw new Error("[sunrice] This bundle needs the Sunrice admin panel (window.Sunrice is missing).");
const h = x.modules.react, f = globalThis.Sunrice;
if (!f) throw new Error("[sunrice] This bundle needs the Sunrice admin panel (window.Sunrice is missing).");
const v = f.modules["@inertiajs/react"];
function S() {
  const i = globalThis.Sunrice;
  if (!i)
    throw new Error("[sunrice] This script runs outside the Sunrice admin panel (window.Sunrice is missing).");
  return i;
}
function n(i, r = {}) {
  return S().t(i, r);
}
const p = globalThis.Sunrice;
if (!p) throw new Error("[sunrice] This bundle needs the Sunrice admin panel (window.Sunrice is missing).");
const c = p.modules["@imajiner/admin-sdk/ui"];
function T({ order: i, data: r }) {
  return Array.isArray(r) ? /* @__PURE__ */ e.jsx(B, {}) : /* @__PURE__ */ e.jsx(C, { order: i.number, data: r });
}
function B() {
  const i = h.useRef(null);
  return h.useLayoutEffect(() => {
    const r = i.current?.closest("[data-card]");
    if (r)
      return r.hidden = !0, () => {
        r.hidden = !1;
      };
  }, []), /* @__PURE__ */ e.jsx("span", { ref: i });
}
function C({ order: i, data: r }) {
  const { booking: s, problem: l, urls: o } = r, [a, b] = h.useState(!1), [g, k] = c.useConfirm(), u = (d) => v.router.post(d, {}, { preserveScroll: !0, onStart: () => b(!0), onFinish: () => b(!1) }), w = (d) => g(
    n("Cancel the :courier booking for :order? You can book again afterwards.", { courier: s?.courier, order: i }),
    () => u(d),
    { label: n("Cancel booking"), destructive: !0 }
  );
  return /* @__PURE__ */ e.jsxs("div", { className: "biteship-card", children: [
    k,
    r.testing && /* @__PURE__ */ e.jsx("div", { children: /* @__PURE__ */ e.jsx(c.Badge, { variant: "outline", children: n("Testing mode: not a real pickup") }) }),
    l && !a && /* @__PURE__ */ e.jsxs("div", { role: "alert", className: "biteship-problem", children: [
      /* @__PURE__ */ e.jsx("p", { children: l.message }),
      l.reason && /* @__PURE__ */ e.jsxs("p", { children: [
        n("Reason from Biteship:"),
        " ",
        /* @__PURE__ */ e.jsx("span", { lang: "en", children: l.reason })
      ] })
    ] }),
    s ? /* @__PURE__ */ e.jsxs("dl", { className: "biteship-facts", children: [
      /* @__PURE__ */ e.jsx(t, { label: n("Status"), children: /* @__PURE__ */ e.jsx(c.Badge, { variant: s.status_tone, children: s.status_label }) }),
      /* @__PURE__ */ e.jsx(t, { label: n("Courier"), children: s.courier || "—" }),
      /* @__PURE__ */ e.jsx(t, { label: n("Tracking number"), children: s.waybill || n("Not issued yet") }),
      s.driver && /* @__PURE__ */ e.jsx(t, { label: n("Driver"), children: s.driver }),
      /* @__PURE__ */ e.jsx(t, { label: n("Booking ID"), children: s.order_id }),
      s.price && /* @__PURE__ */ e.jsx(t, { label: n("Shipping cost"), children: s.price })
    ] }) : /* @__PURE__ */ e.jsx("p", { children: r.service ? n("Not booked yet. The customer chose :service.", { service: r.service }) : n("Not booked yet.") }),
    /* @__PURE__ */ e.jsxs("div", { className: "biteship-actions", children: [
      r.can_book && /* @__PURE__ */ e.jsx(c.Button, { size: "sm", variant: "outline", disabled: a, onClick: () => u(o.book), children: n(s ? "Book again" : "Book pickup") }),
      s?.link && /* @__PURE__ */ e.jsx(m, { href: s.link, children: n("Live tracking") }),
      o.label && /* @__PURE__ */ e.jsx(m, { href: o.label, children: n("Print label") }),
      o.refresh && /* @__PURE__ */ e.jsx(c.Button, { size: "sm", variant: "outline", disabled: a, onClick: () => u(o.refresh), children: n("Refresh") }),
      r.can_cancel && o.cancel && /* @__PURE__ */ e.jsx(c.Button, { size: "sm", variant: "outline", disabled: a, onClick: () => w(o.cancel), children: n("Cancel booking") })
    ] })
  ] });
}
function t({ label: i, children: r }) {
  return /* @__PURE__ */ e.jsxs("div", { children: [
    /* @__PURE__ */ e.jsx("dt", { children: i }),
    /* @__PURE__ */ e.jsx("dd", { children: r })
  ] });
}
function m({ href: i, children: r }) {
  return /* @__PURE__ */ e.jsx(c.Button, { asChild: !0, size: "sm", variant: "outline", children: /* @__PURE__ */ e.jsxs("a", { href: i, target: "_blank", rel: "noopener noreferrer", children: [
    /* @__PURE__ */ e.jsx("svg", { viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", strokeWidth: 2, strokeLinecap: "round", strokeLinejoin: "round", "aria-hidden": "true", children: /* @__PURE__ */ e.jsx("path", { d: "M15 3h6v6M10 14 21 3M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" }) }),
    r
  ] }) });
}
(window.SunriceCommerceQueue ??= []).push((i) => i.registerOrderPanel("biteship", T));
