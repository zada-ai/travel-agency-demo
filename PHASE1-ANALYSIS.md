# Phase 1 — Repository Analysis Report
**Unified Travel Agency Management & Booking Platform**
Date: 2026-12-04 · Scope: analysis only, **no code modified**

---

## 0. Executive summary & blockers

### ⚠️ Blocker 1 — One of the five projects is missing
The working directory contains only **four** of the five projects you listed:

| # | You listed | Found on disk | Status |
|---|------------|---------------|--------|
| 1 | Just Travel (Amadeus + RapidAPI hotel/car) | `just-travel/` | ✅ present |
| 2 | Haramain Tour (Hajj/Umrah) | `Haramain-Tour/` | ✅ present |
| 3 | **Travel Agency Management (Laravel + React, tours/bookings/refunds/admin)** | — | ❌ **NOT found** |
| 4 | PakPay (Pakistani payments) | `pak-pay/` | ✅ present |
| 5 | FlyGasal (flights/PKFARE/PNR/wallet) | `flygasal-api/` | ✅ present (API only) |

Project #3 is the one that was supposed to supply **Tour Packages, generic bookings, refunds and a ready-made admin**. Its absence directly affects the *Tour Packages* module and the *refund/admin* reuse plan. **Please confirm**: locate/clone project #3, or proceed building Tours + admin largely from scratch.

### ⚠️ Blocker 2 — No React frontend exists in any cloned repo
`resources/js` in all three Laravel apps contains only the default Laravel stubs (`app.js`, `bootstrap.js`). FlyGasal is a **headless API** whose React SPA lives in a separate repo that was not cloned. So:
- There is currently **no reusable React UI** to pull from.
- The only real UI present is **Blade** (Just Travel welcome/browse pages; Haramain's Blade admin + Tailwind 4).

**Please confirm the target frontend stack** (Blade + Tailwind, or a React/Inertia SPA) and, if React is wanted, provide the FlyGasal and project-#3 React repositories.

### ⚠️ Blocker 3 — Framework-version split makes "merge" impossible as-is
Versions differ enough that blind merging will not run. A fresh **Laravel 12** skeleton is the only viable base (see §3).

### Headline reuse verdict
| Asset | Verdict |
|-------|---------|
| **pak-pay** (payment package) | ✅ **Reuse almost as-is** — it already *is* the `PaymentGatewayInterface` pattern you asked for. |
| **flygasal-api** flight booking (PKFare + Booking/PNR/ticket model) | ✅ **Reuse as the flight backbone** — strongest architecture of the five. |
| **just-travel** hotel/car **search + sync** (Amadeus/RapidAPI) | 🟡 **Reuse search only** — there is **no booking** here. |
| **Haramain-Tour** Hajj/Umrah **domain & workflow** | 🟡 **Reuse the design, rewrite the schema** — Indonesian-specific + Midtrans. |
| **Voyager** admin (just-travel), **Midtrans** (Haramain), dual `flutter_users` auth | ❌ **Do not carry forward** (see §7). |

---

## 1. Per-project analysis

### 1.1 `just-travel` — Amadeus/RapidAPI search backend + Flutter app backend
- **Framework:** Laravel 10, PHP ^8.1. Sanctum 3.3, Intervention/Image 2.7, **tcg/voyager 1.7.x-dev** (admin).
- **What it actually is:** a **search/catalog + sync backend** for a Flutter mobile app, with a Voyager admin and some Blade marketing pages. **It does not book anything.**
- **Models:** `Airport, Car, Flight, Hotel, Feedback, User, FlutterUser`.
- **Services (the valuable part):**
  - `RapidApiService` — `searchHotels`, `getHotelDetails`, `searchCars`, `getCarDetails`, caching. **Search only.**
  - `HotelSyncService` / `CarSyncService` — pull RapidAPI results into local `hotels`/`cars` tables.
  - `AmadeusTokenManager` — OAuth token only (no booking calls). Migrations add `amadeus_ids` + `rapidapi_fields` to hotels/cars.
- **Controllers:** `Api\{Flight,Car,Airport,Auth}Controller` (Flutter/mobile), plus web `Browse/Hotel/Feedback/WebAuth` and `JustMineTravelAIController` (an AI chat feature).
- **Auth:** **two user systems** — Voyager `users` (admin) **and** a custom `flutter_web` guard over `flutter_users` (customers, with email-verification + reset-code flow).
- **Admin:** **Voyager** (`Voyager::routes()` under `/admin`).
- **Frontend:** Blade pages; `/book-hotel`, `/book-flight`, `/book-car` routes just `return view(...)` — **booking UI is a stub**.
- **Reuse:** `RapidApiService` (+ sync services) and the Amadeus token snippet. **Do not** reuse Voyager or the `flutter_users` dual-auth.

### 1.2 `flygasal-api` — Flight booking / PNR / ticketing (strongest codebase)
- **Framework:** Laravel 10, PHP ^8.1. Sanctum 3.3, doctrine/dbal, **arden28/guardian** + a `create_permission_tables` migration (roles/permissions).
- **What it is:** a **headless flight-booking API** (consumed by an external React SPA that is **not** in this folder).
- **Models (clean domain):** `Flights\{Booking, BookingPassenger, BookingSegment, BookingSegmentTicket, Transaction, Airline, Airport}`, `ApiUser` (agency/B2B), `Country`, `Settings\Setting`, `WebhookEndpoint`, `User`.
- **Service:** `PKfareService` — full lifecycle: `searchFlights`, `getPrecisePricing`, `ancillaryPricing`, `createBooking`, `getBookingDetails`, `cancelBooking`, `orderPricing`, **`ticketOrder`**. Credentials via `config()` (env-driven), signed payloads, Guzzle, logging. ✅ **PKFare genuinely supports search → price → book → ticket → cancel.**
- **Controllers:** versioned `Api/` + `Api/v2/` (Flight, Booking), `Api/Admin/*` (Dashboard, Role, User, ApiUser, Airline, Airport), Auth, Payment gateway, Transaction, Profile, Telegram auth, `WebhookController`.
- **Webhooks:** `pkfare/ticket-issuance-notify-v2`, `refund-result`, `reimbursed-result`, `schedule-change` — signature-validated. This is the real async ticketing flow.
- **Auth:** Sanctum + permission tables + 2FA settings + impersonation logs + Telegram auth.
- **Reuse:** ✅ **The flight booking schema, PKFareService, webhook flow, and permission model are the backbone.** This is the cleanest security/permission model of the set.

### 1.3 `Haramain-Tour` — Hajj/Umrah (richest domain, but Indonesian + Midtrans)
- **Framework:** **Laravel 12**, PHP ^8.2 (newest). Sanctum 4, **Socialite** (Google), barryvdh/**dompdf** (PDF vouchers/docs), **midtrans/midtrans-php** (⚠️ *Indonesian* gateway).
- **What it is:** a full web app + mobile API for an Indonesian Hajj/Umrah operator, with a hand-built Blade admin, Google login, and a chatbot.
- **Models (Indonesian naming):** `Paket` (package), `Pendaftaran` (registration), `Pembayaran` (payment), `Rombongan` (group), `Berita` (news), `Doa`, `KamusEntry`, `PanduanStep`, `IbadahProgress`, `Tracking`, `Notifikasi`, `User`.
- **Key workflow (the gold):** `pendaftarans` table = pilgrim registration with **document uploads** (KTP/passport/visa/vaccine photos), **group/mahram** booking, **payment proof upload**, and an **admin approval workflow** (`status: pending/approved/rejected` + `catatan_admin`), later extended with **refund columns**, e-signature and photo. This is exactly the shape needed for **Hajj/Umrah/Ziyarah *and* Visa** modules.
- **Admin:** hand-built `Admin*Controller` set (Paket, Pendaftaran, Berita, Doa, Kamus, Panduan, MobileContent) — Blade.
- **Auth:** session login/register + **Sanctum** (mobile API) + **Google OAuth**; `role` column on `users`.
- **Frontend:** Blade + **Tailwind 4** (most modern UI present).
- **Reuse:** 🟡 **Reuse the workflow/domain design** (packages, registration, documents, groups, approval, refund). **Do not** import tables verbatim — rename out of Indonesian, drop Indonesia-specific fields (NIK, `golongan_darah`, `transfer_bca/mandiri/bni`), and **replace Midtrans** with pak-pay. Midtrans could later become an optional `MidtransGateway` international driver.

### 1.4 `pak-pay` — Pakistani payment package (reuse as-is)
- **What it is:** a **standalone Laravel package** (`PakPay\PakPay`, not an app), v2.0.0, supports Laravel 8–13 / PHP ^8.0.
- **Architecture (already the pattern you asked for):**
  - Contract: `Contracts\GatewayDriver` — `checkout()`, `charge()`, `verifyCallback()`, `refund()`, `status()`.
  - **Capability-honest:** a driver that can't do a flow throws `UnsupportedFlowException` instead of faking a result — matches your "never assume refund/ticketing is supported" rule.
  - DTOs: `PaymentRequest, PaymentResult, PaymentStatus, RefundResult, Customer`; Enum `PaymentState`; typed exceptions incl. `SignatureVerificationException`.
  - Drivers: **JazzCash, EasyPaisa, Safepay, NayaPay, PayFast, Raast**.
  - `PakPayManager`, Facade, `PakPayServiceProvider`, redirect controller, auto-submit form helper.
  - Callbacks verified with constant-time `hash_equals` + replay protection (per contract docblock).
- **Reuse:** ✅ **Install as a Composer dependency** of the unified app. This becomes your `PaymentGatewayInterface` layer; wrap it in one app-side `PaymentService` so bookings don't talk to drivers directly.

---

## 2. Module coverage matrix (what exists vs. what must be built)

| Required module | Best source | Reality |
|---|---|---|
| **Flight** search/price/book/PNR/ticket/cancel/refund | `flygasal-api` (PKFare) | ✅ Exists & strong. Add `AmadeusFlightProvider` later behind the interface. |
| **Flight markup/commission** | flygasal `Settings` + agency/`ApiUser` | 🟡 Partial — markup logic must be formalized. |
| **Hotel** search/rates | `just-travel` RapidApiService | 🟡 **Search only — no booking/voucher exists.** Must build booking + voucher. |
| **Car** search/pricing | `just-travel` RapidApiService | 🟡 **Search only — no booking exists.** Must build booking. |
| **Tour Packages** | project #3 (**missing**) | ❌ Build new (or wait for repo #3). |
| **Hajj/Umrah/Ziyarah** | `Haramain-Tour` | 🟡 Workflow exists; rewrite schema (de-Indonesianize). Ziyarah is just another package category. |
| **Visa** (types/docs/application/tracking/review) | — | ❌ Not in any repo. Build new, **reusing Haramain's document+approval pattern**. |
| **Payments** (JazzCash/Easypaisa/bank/refund/wallet/invoice) | `pak-pay` + flygasal `Transaction`/wallet | ✅ Gateways ready. 🟡 Wallet/invoice: flygasal `Transaction` + dompdf (Haramain) as starting points. |
| **Admin panel** (one Super Admin) | flygasal permissions + Haramain blade admin | 🟡 Build ONE new admin (see §7). Voyager must be dropped. |
| **Customer panel** | Haramain (web) + flygasal (API) | 🟡 Assemble new from pieces. |

> **Honest capability note:** real **booking/ticketing exists only for flights (PKFare)**. Hotels and cars from RapidAPI/Amadeus here are **search/catalog only** — do not assume live hotel/car booking or cancellation until a provider that supports it is wired in.

---

## 3. Dependency & version conflicts

| Concern | just-travel | flygasal-api | Haramain-Tour | pak-pay |
|---|---|---|---|---|
| Laravel | 10 | 10 | **12** | 8–13 (lib) |
| PHP | ^8.1 | ^8.1 | ^8.2 | ^8.0 |
| Sanctum | 3.3 | 3.3 | **4.x** | — |
| Admin | **Voyager 1.7.x-dev** | API + permission tables | hand-built Blade | — |
| Permissions | Voyager roles | `arden28/guardian` + permission tables | `role` column | — |
| Payments | — | gateway controller (stub) | **Midtrans** | **pak-pay drivers** |
| Frontend | Blade + Vite | Blade stub (React is elsewhere) | **Blade + Tailwind 4** | — |

**Hard conflicts:**
1. **Voyager pins Laravel 10** — `tcg/voyager 1.7.x-dev` will not install on Laravel 12. Voyager cannot survive the merge; its admin must be replaced.
2. **Three different auth/role systems** (Voyager roles vs. `flutter_users` guard vs. `arden28/guardian`/permission tables vs. Haramain `role` column). Must collapse to one.
3. **Two payment philosophies** (Midtrans vs. pak-pay). Keep pak-pay; demote Midtrans to an optional international driver.
4. **Sanctum 3 vs 4** — standardize on 4.

---

## 4. Conflict resolutions (recommended, with reasons)

| Decision | Choice | Why |
|---|---|---|
| **Base framework** | New **Laravel 12** skeleton | Highest common version (Haramain already there); nothing else is reusable wholesale anyway. |
| **Payments** | **pak-pay** (Composer dep) as the gateway layer | Already the exact interface pattern, Pakistani gateways, capability-honest, refund-aware. |
| **Flights** | flygasal PKFare + its Booking/PNR/ticket schema | Only real end-to-end booking; cleanest domain + webhook flow. |
| **Hotels/Cars** | just-travel search services, behind new `HotelProviderInterface`/`CarProviderInterface`; **build booking new** | Reuse proven search; booking doesn't exist, so build it once, cleanly. |
| **Hajj/Umrah/Visa** | Haramain workflow design, **rewritten schema**; Visa built new from the same pattern | Keeps the valuable approval/document flow without Indonesian/Midtrans baggage. |
| **Auth/roles** | Single `users` table + **Sanctum 4** + **spatie/laravel-permission** | Cleanest, most standard; flygasal's permission-table approach is closest to this already. |
| **Admin** | **One** new Super Admin (recommend **Filament 3**), permission-gated | Voyager can't run on L12; Filament gives a modern single panel fast. (Alt: keep flygasal's API-admin + custom SPA.) |
| **Midtrans** | Optional future `MidtransGateway` driver | Honors "add providers later without rewrite"; not needed for Pakistani launch. |

---

## 5. Target provider-interface layout (Phase 2 preview — not yet built)
```
App\Contracts\
  FlightProviderInterface   -> PKFareFlightProvider (from flygasal) , AmadeusFlightProvider (later)
  HotelProviderInterface    -> RapidApiHotelProvider (from just-travel)
  CarProviderInterface      -> RapidApiCarProvider   (from just-travel)
  PaymentGatewayInterface   -> pak-pay GatewayDriver (JazzCash/EasyPaisa/Safepay/NayaPay/PayFast/Raast)
App\Services\  (orchestration: markup/commission, wallet, invoices, booking state machine)
```
All external calls stay in providers; credentials via `.env`/`config()` (already the convention in PKFareService and pak-pay).

---

## 6. "Do NOT reuse" list (with reasons)
- **Voyager** (just-travel admin) — pins Laravel 10; replaced by the unified admin.
- **`flutter_users` + `flutter_web` guard** (just-travel) — second parallel user system; collapse into one `users` table.
- **Midtrans integration** (Haramain) — Indonesian gateway, out of scope for Pakistani payments (optional later).
- **Indonesian-specific schema/fields** (Haramain `pendaftarans`: NIK, `golongan_darah`, `transfer_bca/mandiri/bni`, language) — rewrite, don't import.
- **just-travel booking routes** (`/book-*` returning static views) — stubs, not functionality.
- **`arden28/guardian`** — superseded by spatie/laravel-permission for consistency (keep the *permission-table concept*, not the package).

---

## 7. Open questions for you (needed before Phase 2)
1. **Project #3 (Travel Agency Management / Tours):** locate & clone it, or build Tours + refunds + admin from scratch?
2. **Frontend:** Blade + Tailwind, or React/Inertia SPA? If React, please provide the FlyGasal (and #3) React repos — none are present.
3. **Admin:** OK to standardize on **Filament 3** for the single Super Admin panel (dropping Voyager)?
4. **Hotels/Cars:** are you OK that these are **search-only** today and that live booking must be built (and may need a booking-capable provider beyond RapidAPI)?
5. **Agency/B2B:** flygasal has an agency/`ApiUser` model — is multi-agency (resellers with their own markup) in scope, or single-agency only?

---

*Phase 1 complete. No source code was modified. Phase 2 (unified architecture + migration/database plan) will not begin until the questions above are resolved.*
