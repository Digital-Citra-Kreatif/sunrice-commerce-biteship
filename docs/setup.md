# Biteship: setup, webhook and go-live

A store-owner's checklist for `sunrice/commerce-biteship` 0.4. The README has the details of every
setting; this page is what to do, in order.

## 1. Install (the developer)

Use Commerce 0.6.157 or later in the 0.6 series so the order page can skip empty panels.

```bash
composer require sunrice/commerce-biteship:^0.4
php artisan sunrice:assets && php artisan config:cache
```

No migrations, no panel provider edit. Until a key is set the dashboard's health card says
**Biteship shipping: Not configured** and checkout shows no Biteship rates.

## 2. Testing Mode key

1. In the Biteship dashboard (<https://dashboard.biteship.com>) turn on **Mode Testing** (sidebar).
2. **Integrations → API → Tambah Kunci API**: copy the key (`biteship_test.…`).
3. In the site's `.env` (never in the admin, chat or email):

   ```dotenv
   BITESHIP_API_KEY=biteship_test.…
   BITESHIP_WEBHOOK_TOKEN=<a random string, e.g. from: openssl rand -hex 16>
   ```

4. `php artisan config:cache`.

Testing Mode simulates bookings (no courier comes, nothing is charged); rates, areas and tracking
are real data.

## 3. Webhook URL (paste in the dashboard)

**Integrations → Pengaturan → Webhook → Tambah Webhook** (in Testing Mode, and again later in live
mode: each mode has its own webhooks):

```
https://<your-store>/biteship/webhook?token=<BITESHIP_WEBHOOK_TOKEN>
```

For example, on a staging site: `https://staging.example.com/biteship/webhook?token=<the token>`.
Events: `order.status`, `order.price`, `order.waybill_id`. Biteship calls it once when you save; it
answers 200. Biteship doesn't sign webhooks, so the store never trusts their body: it only takes the
order id and fetches the booking from Biteship's API. The token keeps strangers from triggering
those fetches (calls without it answer 403 once the token is set).

## 4. Store settings

1. Settings → Store → **General**: the store address **with its postal code** and the store phone
   (the courier needs it at pickup).
2. Settings → Store → **Features**: **Biteship** on (it is by default when installed).
3. Settings → Store → **Shipping** → a zone (e.g. Indonesia) → **Add method → Biteship (live courier
   rates)**: couriers, when to book (from the order page, or automatically when paid), pickup or
   drop-off, insurance, label, what you ship. Keep the store-pickup method next to it.

Rates are quoted per cart and destination and cached for 10 minutes; bundles weigh what is in them;
addresses are matched by the village's postal code (Commerce's region list), else Biteship's area
for the district.

## 5. Test

Place an order with a Biteship rate, mark it paid (or pay in sandbox), **Book pickup** on the order
page, print the label, then use Biteship's yellow **Play Webhook** buttons on that order to walk it
through picked up → in transit → delivered and watch the order page follow.

## 6. Go-live checklist

- [ ] **Integrations → API → Aktivasi Order API** done (live key, couriers, the test order's id and a
      label printed from it), status **Aktif**.
- [ ] `BITESHIP_API_KEY=biteship_live.…` in `.env`, `php artisan config:cache`.
- [ ] The webhook added again with Testing Mode off (same URL with the token).
- [ ] Biteship balance topped up (bookings are paid from it); COD enabled by Biteship if you offer it.
- [ ] Queue worker and scheduler running (automatic bookings, hourly tracking fallback).
- [ ] Health card / `php artisan commerce:doctor`: "Biteship shipping: Live."
