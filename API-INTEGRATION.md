# API-INTEGRATION — Providers & Gateways

How external integrations are structured, what each one actually supports (honestly),
and how to add new ones. All credentials come from `.env` via `config()` — never hardcoded.

## Design
- **Contracts:** `App\Contracts\{FlightProviderInterface, HotelProviderInterface, CarProviderInterface}` and pak-pay's `GatewayDriver` (payments).
- **Implementations:** isolated under `App\Providers\Travel\*`; low-level HTTP clients under `App\Services\External\*`.
- **Resolution:** `config/travel.php` maps a product's default + available providers; `App\Support\Providers\*ProviderManager` resolves the class by key; `AppServiceProvider` binds the default to each interface.
- **Capability honesty:** a provider that can't do a flow throws `App\Support\Providers\Exceptions\UnsupportedFlowException` (payments: pak-pay's own `UnsupportedFlowException`). Nothing is faked.

## Adding a provider (no booking-layer changes)
1. `class FooFlightProvider implements FlightProviderInterface { ... }`
2. Add `'foo' => FooFlightProvider::class` to `config('travel.flight.providers')`.
3. (Optional) set `FLIGHT_PROVIDER=foo` to make it the default.

---

## Flights

### PKFare — `PKFareFlightProvider` → `Services\External\PKfareClient` (ported from flygasal-api)
**Supported (verified against the ported client):** search (`/json/shoppingV8`), precise pricing (`/json/precisePricing_V10`), ancillary pricing, booking/PNR (`/json/preciseBooking_V7`), order detail (`/json/orderDetail/v10`), order pricing (`/json/orderPricingV5`), **ticket issuance** (`/json/ticketing`), cancel (`/json/cancel`).
**Auth:** `partnerId` + `md5(partnerId.apiSecret)` signature. **Env:** `PKFARE_API_KEY`, `PKFARE_API_SECRET`, `PKFARE_API_BASE_URL`.
**Async:** ticket issuance / refund / schedule-change arrive via **webhooks** (`/api/pkfare/*`) — see Webhooks below.
**Refund:** PKFare settles refunds asynchronously after a cancel + refund webhook; there is no synchronous refund endpoint, so `refund()` initiates cancel and the webhook settles the `refunds` row.

### Amadeus — `AmadeusFlightProvider` (SCAFFOLD)
just-travel contained only an OAuth token manager — **no booking flow**. Every method throws `UnsupportedFlowException` until the Amadeus Self-Service endpoints are implemented. Registered so it can be switched on later without touching the booking layer. **Env:** `AMADEUS_CLIENT_ID`, `AMADEUS_CLIENT_SECRET`.

## Hotels

### RapidAPI (Zilyo/Hotels.com) — `RapidApiHotelProvider` → `Services\External\RapidApiClient` (ported from just-travel)
**Supported:** `search()` (`/search`), `details()` (`/v2/hotels/details`), with response caching.
**Not supported by this host:** `book()`, `cancel()` → throw `UnsupportedFlowException`. The `hotel_bookings` table exists, so a booking-capable provider can be added later with no schema change. **Env:** `RAPIDAPI_KEY`, `RAPIDAPI_HOST`.

## Cars

### RapidAPI — `RapidApiCarProvider` (HONEST PLACEHOLDER)
just-travel's own code documents that the configured Hotels.com/Zilyo host **has no car endpoint**, so all methods throw `UnsupportedFlowException`. `CarProviderInterface` + `car_bookings` are in place; supply a car-capable provider to enable cars.

---

## Payments — pak-pay (`PaymentService` wraps it)

Installed as a local path Composer package (`pak-pay/pak-pay`). `App\Services\Payment\PaymentService` is the single entry point; amounts are converted to **paisa** (pak-pay's unit).

| Gateway | Upstream status | Notes |
|---|---|---|
| JazzCash | **Implemented** | hosted checkout + wallet charge + status + refund endpoints |
| Easypaisa | **Implemented** | hosted + mobile-account + status |
| Safepay | **Implemented** | hosted + webhook signature + refund |
| NayaPay | **Implemented** | hosted + status |
| PayFast | **Scaffold only** (endpoints TODO upstream) | do **not** assume it works until completed |
| Raast | **Scaffold only** (via aggregator) | same caveat |
| manual | app-level | bank transfer + uploaded proof (`documents`) + admin verification |
| wallet | app-level | debits `wallets` |

**Flow:** `PaymentService::initiate($booking, $gateway)` → pak-pay `checkout()` (hosted redirect) → customer pays → gateway callback → `handleCallback()` verifies signature (pak-pay uses `hash_equals` + replay protection) → updates `payments` + `bookings.payment_status` + writes a `transactions` ledger row.
**Refunds:** `RefundService::process()` tries the gateway `refund()`; on `UnsupportedFlowException` it falls back to wallet/manual. Never faked.
**Env:** per-gateway keys in `.env.example`; `config/pakpay.php` published from the package. Some endpoints are marked `// VERIFY` in pak-pay config — verify against official docs before going live.

## Webhooks (to be registered in `routes/api.php` + `App\Http\Webhooks`)
- `POST /api/pkfare/ticket-issuance-notify-v2` → fill `flight_booking_segment_tickets`, set booking confirmed.
- `POST /api/pkfare/refund-result` → settle `refunds`.
- `POST /api/pkfare/reimbursed-result`, `POST /api/pkfare/schedule-change`.
- Gateway return/callback routes per `*_RETURN_URL` → `PaymentService::handleCallback()`.
(Ported from flygasal-api's webhook controller; signature-validated.)
