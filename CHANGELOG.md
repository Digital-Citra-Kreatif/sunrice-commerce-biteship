# Changelog

## 0.4.6 (2026-12-31)

- The store's A6 shipping label now says "Order number" in English and "Nomor pesanan" in Indonesian.

## 0.4.5 (2026-12-31)

- Commerce now omits the Biteship panel when the feature is off or the order uses another shipping
  method. Requires `sunrice/commerce` `^0.6.157`.

## 0.4.4 (2026-12-31)

- The Biteship line in Features reads in Indonesian for staff on the Indonesian panel.

## 0.4.3 (2026-12-30)

- **A refused booking says what to do next**, once, in the order page's Biteship panel and in the
  panel's language, with Biteship's own reason under it. Screen readers announce it. The same goes
  for a refused cancellation or refresh, and for when Biteship doesn't answer or isn't connected.
- **Cancelling a booking asks in the panel's own dialog**, naming the courier and the order.
- **The Biteship panel looks and reads like the rest of the order page**, in English and Indonesian,
  light and dark. Links that open a new tab show it, and orders that aren't shipped with Biteship no
  longer have an empty panel.
- **The shipping method's form shows what applies**: a setting left empty shows its default instead
  of "—", and does the same as before. Its help says in plain words whether Biteship is connected; the
  key, the webhook token and the webhook address are in [docs/setup.md](docs/setup.md).
- Needs Sunrice Admin 0.8.31 (`sunrice/admin` `^0.8.31`). The panel now has a stylesheet: run
  `php artisan sunrice:assets` after updating.

## 0.4.2 (2026-12-06)

- **Instant and same-day couriers with Commerce's map pins.** The customer's pin (Commerce ≥ 0.6.69, Use my
  location or Set pin on map) and the store's (Settings → General → Map pin, or `BITESHIP_ORIGIN_LATITUDE`/
  `LONGITUDE`) are sent with the rate request; instant couriers and regular couriers' same-day services
  (`service_type` `instant`/`same_day`) are offered only when both exist, otherwise checkout silently lists the
  regular couriers only.
- **Bookings use the store's pin.** A booking from the store read the raw settings address and sent no
  `origin_coordinate` when the pin was set in Settings (only the env pair worked), so an instant booking lacked
  the pickup point; it now uses Commerce's shipping origin (`ShippingOrigins::store()`), as the rate did.
- A point off the map (`0,0`, out of range) is ignored instead of sent.

## 0.4.1 (2026-12-06)

- The Biteship method's form says whether Biteship is configured ("Not configured: add
  BITESHIP_API_KEY to .env…", Testing Mode or live, whether `BITESHIP_WEBHOOK_TOKEN` is set) and
  gives the webhook URL to paste in Biteship's dashboard (the token named, never shown).
- The form's labels read in Indonesian for staff on the Indonesian panel (`resources/lang/id.json`).

## 0.4.0 (2026-12-06)

Needs Sunrice Commerce 0.6 and Sunrice 0.8 (`sunrice/commerce` `^0.6`, `sunrice/admin` `^0.8`).
Update with `composer require sunrice/commerce-biteship:^0.4 -W`. No migration.

- **No panel provider edit**: the admin plugin registers itself after commerce's
  (`commerce-biteship.register_plugin`, on by default; an app that adds it itself is left alone).
- **Retries and timeouts**: a 5 s connect timeout and two quick retries when Biteship doesn't answer
  or fails with a 5xx (`BITESHIP_CONNECT_TIMEOUT`, `BITESHIP_RETRIES`); booking again stays safe
  (the order number is the reference). Connection errors no longer carry transport details.
- **Health check** says "Not configured" while there is no key and no active Biteship method, and is
  an error once a method is active without it.
- Tests for rates cached per cart and destination, bundle weights, insurance, retries and Biteship's
  documented webhook bodies; [docs/setup.md](docs/setup.md) for store owners.

- The health check warns in production when `BITESHIP_WEBHOOK_TOKEN` is empty: the webhook then
  accepts calls from anyone (each can only make the store fetch a booking from Biteship again).
  The README now sets the token up as part of adding the webhook. Webhooks without a configured
  token keep working as before.

## 0.3.0 (2026-11-21)

- Requires Sunrice 0.8 and Sunrice Commerce 0.4 (`sunrice/admin` `^0.8`, `sunrice/commerce` `^0.4`),
  which need each other: Commerce 0.3 doesn't run on Sunrice 0.8. Stay on 0.2 for older versions.
  Update with `composer require sunrice/commerce-biteship:^0.3 -W`.

## 0.2.0 (2026-11-19)

Works with Sunrice Commerce 0.1, 0.2 or 0.3; shipping from a branch and order scopes need commerce
0.3. Update with `composer require sunrice/commerce-biteship:^0.2`. The new **Shipping label** setting
defaults to the store's label, so nothing changes until you choose Biteship's.

- Fix: the order page's Biteship panel and booking use the newest Biteship shipment. Commerce orders
  an order's shipments by id, so `latest('id')` still found the oldest one.
- **Hourly tracking applies the whole booking**: `commerce:tick`'s check (`track()`) now updates the
  shipment as a webhook does. Before, it only noticed deliveries, so with a missed webhook a
  cancelled, rejected, returned or repriced booking kept its old status on the order page.
- Statuses written in camelCase (`pickingUp`, as Biteship's status docs show them) are read as the
  API's snake_case (`picking_up`).
- **Biteship's own label**: a new method setting, **Shipping label**, chooses between the store's
  A6 label (the default, as before) and Biteship's label from its Shipping Label API
  (`GET /v1/orders/{id}/shipping_labels`, Biteship's Grow plan or higher), on 10 × 15 cm, 8 × 10 cm
  or A4 paper (**Biteship label paper**). Print label opens Biteship's PDF; if Biteship refuses,
  the store's label is printed. `Client::shippingLabel()` returns the PDF's URL.
- Works with Sunrice Commerce 0.3 (`sunrice/commerce` `^0.1 || ^0.2 || ^0.3`).
- **Order scopes**: the order page's Biteship buttons and the label (book, cancel, refresh, print)
  answer `404` for an order outside the staff member's scope (commerce 0.3's
  `Commerce::scopeAdminOrders()`), and resolve the order after sign-in, as commerce's own order
  pages do. Before, a scoped staff member could reach them by order id.
- **Labels from a branch**: a label's sender is the branch the pickup was booked at (the order's
  shipping origin), not always the store address.
- **Ships from a branch**: with sunrice/commerce's shipping origins (`Commerce::shippingOriginUsing()`, commerce 0.3), rates are quoted from the cart's origin, with its own postal code and map point (so GoSend and Grab can be offered), and the pickup is booked there with its name and phone (`Order::shippingOrigin()`). The `commerce-biteship.origin.*` overrides apply to the store address only. Nothing changes without an extension's origin, or on commerce 0.2.

## 0.1.0 (2026-11-07)

The first release. Needs Sunrice Commerce 0.1 or 0.2 (`sunrice/commerce`, on `sunrice/admin` and `sunrice/cms` 0.6 or 0.7),
PHP 8.4 and Laravel 13.

- Ported to the split Sunrice: commerce runs on the panel (`sunrice/admin`) and the CMS
  (`sunrice/cms`). `BiteshipPlugin` (add it after commerce in the panel provider) registers the
  order page's booking routes and the Biteship panel's script, loaded after commerce's bundle on
  its pages (window.Sunrice.modules, runtime 3). The admin pages moved from `/cms/commerce/…` to
  `/admin/commerce/…`; route names stay `sunrice.admin.commerce-biteship.*`.
- First release: Biteship live rates at checkout, pickup booking (automatic when paid, or from the
  order page), cancelling until pickup and booking again, taking over a booking Biteship already
  has for the reference, tracking through webhooks (verified against the API, optional token) and
  `commerce:tick`, price changes at pickup, shipping labels with the waybill barcode, a health
  check and Testing Mode.
