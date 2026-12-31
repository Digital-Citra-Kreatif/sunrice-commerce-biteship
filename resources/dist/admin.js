const m = globalThis.Sunrice;
if (!m) throw new Error("[sunrice] This bundle needs the Sunrice admin panel (window.Sunrice is missing).");
const e = m.modules["react/jsx-runtime"], j = globalThis.Sunrice;
if (!j) throw new Error("[sunrice] This bundle needs the Sunrice admin panel (window.Sunrice is missing).");
const w = j.modules.react, p = globalThis.Sunrice;
if (!p) throw new Error("[sunrice] This bundle needs the Sunrice admin panel (window.Sunrice is missing).");
const v = p.modules["@inertiajs/react"];
function S() {
  const r = globalThis.Sunrice;
  if (!r)
    throw new Error("[sunrice] This script runs outside the Sunrice admin panel (window.Sunrice is missing).");
  return r;
}
function i(r, s = {}) {
  return S().t(r, s);
}
const x = globalThis.Sunrice;
if (!x) throw new Error("[sunrice] This bundle needs the Sunrice admin panel (window.Sunrice is missing).");
const c = x.modules["@imajiner/admin-sdk/ui"];
function T({ order: r, data: s }) {
  const { booking: n, problem: l, urls: o } = s, [a, h] = w.useState(!1), [g, k] = c.useConfirm(), u = (d) => v.router.post(d, {}, { preserveScroll: !0, onStart: () => h(!0), onFinish: () => h(!1) }), f = (d) => g(
    i("Cancel the :courier booking for :order? You can book again afterwards.", { courier: n?.courier, order: r.number }),
    () => u(d),
    { label: i("Cancel booking"), destructive: !0 }
  );
  return /* @__PURE__ */ e.jsxs("div", { className: "biteship-card", children: [
    k,
    s.testing && /* @__PURE__ */ e.jsx("div", { children: /* @__PURE__ */ e.jsx(c.Badge, { variant: "outline", children: i("Testing mode: not a real pickup") }) }),
    l && !a && /* @__PURE__ */ e.jsxs("div", { role: "alert", className: "biteship-problem", children: [
      /* @__PURE__ */ e.jsx("p", { children: l.message }),
      l.reason && /* @__PURE__ */ e.jsxs("p", { children: [
        i("Reason from Biteship:"),
        " ",
        /* @__PURE__ */ e.jsx("span", { lang: "en", children: l.reason })
      ] })
    ] }),
    n ? /* @__PURE__ */ e.jsxs("dl", { className: "biteship-facts", children: [
      /* @__PURE__ */ e.jsx(t, { label: i("Status"), children: /* @__PURE__ */ e.jsx(c.Badge, { variant: n.status_tone, children: n.status_label }) }),
      /* @__PURE__ */ e.jsx(t, { label: i("Courier"), children: n.courier || "—" }),
      /* @__PURE__ */ e.jsx(t, { label: i("Tracking number"), children: n.waybill || i("Not issued yet") }),
      n.driver && /* @__PURE__ */ e.jsx(t, { label: i("Driver"), children: n.driver }),
      /* @__PURE__ */ e.jsx(t, { label: i("Booking ID"), children: n.order_id }),
      n.price && /* @__PURE__ */ e.jsx(t, { label: i("Shipping cost"), children: n.price })
    ] }) : /* @__PURE__ */ e.jsx("p", { children: s.service ? i("Not booked yet. The customer chose :service.", { service: s.service }) : i("Not booked yet.") }),
    /* @__PURE__ */ e.jsxs("div", { className: "biteship-actions", children: [
      s.can_book && /* @__PURE__ */ e.jsx(c.Button, { size: "sm", variant: "outline", disabled: a, onClick: () => u(o.book), children: i(n ? "Book again" : "Book pickup") }),
      n?.link && /* @__PURE__ */ e.jsx(b, { href: n.link, children: i("Live tracking") }),
      o.label && /* @__PURE__ */ e.jsx(b, { href: o.label, children: i("Print label") }),
      o.refresh && /* @__PURE__ */ e.jsx(c.Button, { size: "sm", variant: "outline", disabled: a, onClick: () => u(o.refresh), children: i("Refresh") }),
      s.can_cancel && o.cancel && /* @__PURE__ */ e.jsx(c.Button, { size: "sm", variant: "outline", disabled: a, onClick: () => f(o.cancel), children: i("Cancel booking") })
    ] })
  ] });
}
function t({ label: r, children: s }) {
  return /* @__PURE__ */ e.jsxs("div", { children: [
    /* @__PURE__ */ e.jsx("dt", { children: r }),
    /* @__PURE__ */ e.jsx("dd", { children: s })
  ] });
}
function b({ href: r, children: s }) {
  return /* @__PURE__ */ e.jsx(c.Button, { asChild: !0, size: "sm", variant: "outline", children: /* @__PURE__ */ e.jsxs("a", { href: r, target: "_blank", rel: "noopener noreferrer", children: [
    /* @__PURE__ */ e.jsx("svg", { viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", strokeWidth: 2, strokeLinecap: "round", strokeLinejoin: "round", "aria-hidden": "true", children: /* @__PURE__ */ e.jsx("path", { d: "M15 3h6v6M10 14 21 3M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" }) }),
    s
  ] }) });
}
(window.SunriceCommerceQueue ??= []).push((r) => r.registerOrderPanel("biteship", T));
