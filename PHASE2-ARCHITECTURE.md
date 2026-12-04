# Phase 2 — Unified Architecture & Database Plan
**Unified Travel Agency Management & Booking Platform**
Date: 2026-12-04 · Status: **design for review — no implementation code yet**

Locked decisions (from your Phase-1 answers):
1. Tours / generic bookings / refunds → **built from scratch**.
2. Frontend → **React + Inertia SPA** (customer-facing).
3. Admin → **Filament 3** single Super Admin panel (Voyager removed).
4. Hotels/cars → **search-only now**, architecture ready for a booking-capable provider later.
5. **Single-agency now**, schema & services **extensible to multi-agency/B2B**.

---

## 1. Guiding principles

1. **One Laravel 12 application, one database, one `users` table.** Nothing is merged blindly; reusable code is ported into a clean modular skeleton.
2. **Unified order model.** Every money-bearing action (flight, hotel, car, tour, visa, Hajj/Umrah registration) creates **one `bookings` header row** + **one product-detail row**. Payments, refunds, invoices and the ledger attach to the header, so they work identically for every product.
3. **Providers behind interfaces.** All external APIs (flight/hotel/car/payment) sit behind contracts resolved by a manager/registry. Adding Amadeus, a booking-capable hotel API, or a new gateway is **additive** — a new class + a config entry, no restructuring.
4. **Capability honesty (hard rule).** A provider/gateway that cannot ticket, cancel, or refund throws `UnsupportedFlowException`; the app never fakes a result. (pak-pay already enforces this.)
5. **Agency-aware from day one.** An `agencies` table exists now with one seeded row; `agency_id` is carried on all tenant-scoped tables (default → the platform agency). Multi-agency later = turn on a global scope, no data migration.
6. **Secrets only in `.env`/`config()`.** Never hardcoded. (Already the convention in `PKfareService` and pak-pay.)

---

## 2. Module map

| # | Module | Source basis | Build type |
|---|--------|--------------|-----------|
| 1 | Flights | flygasal PKFare + Booking/PNR/ticket schema | **Port + wrap** |
| 2 | Hotels | just-travel RapidApiService (search) | **Port search**, booking tables ready |
| 3 | Cars | just-travel RapidApiService (search) | **Port search**, booking tables ready |
| 4 | Tours | — | **New** |
| 5 | Hajj/Umrah/Ziyarah | Haramain workflow (rewritten) | **New schema, ported workflow** |
| 6 | Visa | Haramain doc/approval pattern | **New** |
| 7 | Payments / Wallet / Invoices / Refunds | pak-pay + flygasal transactions | **Port + wrap** |
| 8 | Admin (Super Admin) | Filament 3 | **New** |
| 9 | Customer panel | Inertia + React | **New** |
| 10 | CMS / SEO / Content | flygasal Settings + new | **New** |
| 11 | Notifications | Laravel notifications | **New** |
| 12 | Audit logs | spatie/laravel-activitylog | **New** |

---

## 3. Tech stack & application skeleton

**Stack:** Laravel 12 · PHP 8.2+ · MySQL 8 (or MariaDB) · Sanctum 4 · spatie/laravel-permission · spatie/laravel-activitylog · barryvdh/laravel-dompdf · Filament 3 (admin, Livewire) · Inertia 2 + React 18 + Vite + Tailwind (customer SPA) · Laravel Queues (database/Redis) · `pak-pay` (Composer package).

> **Two UI stacks, one app:** Filament (Livewire) serves `/admin`; Inertia-React serves the customer site. They coexist on separate route groups — a standard, supported setup. No conflict because they never share routes.

```
app/
├── Contracts/                 # Provider & gateway interfaces
│   ├── FlightProviderInterface.php
│   ├── HotelProviderInterface.php
│   └── CarProviderInterface.php
├── Providers/Travel/          # External API implementations (isolated)
│   ├── Flight/PKFareFlightProvider.php
│   ├── Flight/AmadeusFlightProvider.php      (future, stubbed)
│   ├── Hotel/RapidApiHotelProvider.php
│   └── Car/RapidApiCarProvider.php
├── Support/Providers/         # Manager/registry that resolves providers from config
│   ├── FlightProviderManager.php
│   ├── HotelProviderManager.php
│   └── CarProviderManager.php
├── Services/                  # Orchestration (no HTTP calls here)
│   ├── Booking/BookingService.php
│   ├── Booking/RefundService.php
│   ├── Pricing/PricingService.php            # markup + commission
│   ├── Payment/PaymentService.php            # wraps pak-pay + wallet + manual
│   ├── Payment/WalletService.php
│   ├── Document/DocumentService.php
│   ├── Invoice/InvoiceService.php
│   ├── Voucher/VoucherService.php
│   └── Notification/NotificationService.php
├── Models/                    # Grouped by domain (Flight/, Hotel/, Tour/, ...)
├── Jobs/                      # Queued provider calls, PDF gen, notifications
├── Http/
│   ├── Controllers/Api/       # Mobile/public API (Sanctum tokens)
│   ├── Controllers/Web/       # Inertia controllers (customer SPA)
│   └── Webhooks/              # PKFare + gateway callbacks
├── Filament/                  # Admin resources, pages, widgets
└── Policies/
config/
├── travel.php                 # provider registry + default providers
├── pak-pay.php                # (published from package)
└── ...
resources/js/                  # React + Inertia pages/components
```

---

## 4. Authentication & authorization

- **Single `users` table** for everyone (customer, staff, admin, future agent). No second `flutter_users` table.
- **Guards:** `web` (session) → Inertia SPA **and** Filament. `sanctum` (token) → mobile/public API. (Inertia uses Sanctum SPA cookie/session auth.)
- **Social login:** Laravel Socialite (Google) ported from Haramain → `users.google_id`, `avatar`.
- **Roles (spatie/laravel-permission):** `super_admin`, `admin`, `staff` (granular perms), `agent` (reserved for B2B), `customer`. Granular permissions per module/action (`bookings.view`, `visa.approve`, `refunds.process`, …).
- **Authorization:** a Policy per model; Filament resources and API controllers both check the same permissions. `super_admin` bypasses via Gate::before.
- **Security:** CSRF (web), Sanctum (api), rate limiting on auth + search + webhooks, signed URLs for document downloads, 2FA fields reserved on `users` (ported from flygasal), email verification (ported).

---

## 5. Database schema

### 5.1 Core / tenancy / auth
| Table | Key columns | Notes |
|-------|-------------|-------|
| `agencies` | id, name, slug, status, contact json, branding json, settings json | **Seed one row now.** FK target for all `agency_id`. |
| `users` | id, **agency_id**(nullable, default 1), name, email, phone, password, status, email_verified_at, google_id, avatar, locale, two_factor_* | Single user table. |
| `roles`,`permissions`,`model_has_roles`,`model_has_permissions`,`role_has_permissions` | spatie standard | RBAC. |
| `personal_access_tokens` | Sanctum | API tokens. |
| `settings` | key, value(json), group | Ported from flygasal; app/agency config. |
| `activity_log` | spatie standard | Audit trail. |
| `countries`,`airports`,`airlines` | reference data | Ported from flygasal/just-travel. |

### 5.2 Unified booking core
| Table | Key columns | Notes |
|-------|-------------|-------|
| `bookings` (header) | id, **agency_id**, user_id, **reference**(unique), **booking_type**(flight/hotel/car/tour/visa/package), status(pending/confirmed/cancelled/completed/failed), payment_status(unpaid/partial/paid/refunded), currency, base_amount, markup_amount, tax_amount, discount_amount, total_amount, contact_name/email/phone, meta json, timestamps | **One row per order, every product.** |
| `transactions` (ledger) | id, agency_id, user_id, booking_id(nullable), amount, currency, type(payment/refund/wallet_topup/wallet_debit/commission), status, payment_gateway_reference, description, transaction_date | Ported & extended from flygasal. |

### 5.3 Flight (ported from flygasal, re-homed under the header)
| Table | Key columns |
|-------|-------------|
| `flight_bookings` | id, booking_id, provider(pkfare/amadeus), order_num(unique), pnr, solution_id, fare_type, adt_fare, adt_tax, chd_fare, chd_tax, infants, adults, children, plating_carrier, baggage_info json, raw json |
| `flight_booking_passengers` | id, flight_booking_id, passenger_index, psg_type(ADT/CHD/INF), sex, birthday, first/last_name, nationality, card_type, card_num, card_expired_date, ticket_num, associated_passenger_index |
| `flight_booking_segments` | id, flight_booking_id, segment_no, segment_id, airline, equipment, dep/arr_terminal, departure_date, arrival_date, departure, arrival, flight_num, air_pnr, pnr, cabin_class, booking_code |
| `flight_booking_segment_tickets` | id, segment_id, passenger_id, ticket_num, status | per-passenger-per-segment ticket mapping |

> flygasal's current `bookings` columns split cleanly: order/contact/amount → header; flight specifics → `flight_bookings`. Passenger/segment/ticket tables port **as-is**.

### 5.4 Hotel / Car (search cache + booking tables ready)
| Table | Key columns |
|-------|-------------|
| `hotels` | id, provider, provider_hotel_id, name, city, country, address, geo, stars, images json, amenities json, synced_at | Search **cache** (from just-travel sync), not source of truth. |
| `cars` | id, provider, provider_car_id, name, category, vendor, location, specs json, synced_at | Search cache. |
| `hotel_bookings` | id, booking_id, provider, provider_hotel_id, hotel_snapshot json, check_in, check_out, rooms, guests json, rate json, provider_booking_ref(nullable), voucher_path(nullable), status | Ready; `provider_booking_ref` null until a booking-capable provider is wired. |
| `car_bookings` | id, booking_id, provider, provider_car_id, pickup_location, dropoff_location, pickup_at, dropoff_at, rate json, provider_booking_ref(nullable), status | Ready. |

### 5.5 Tours (new)
| Table | Key columns |
|-------|-------------|
| `destinations` | id, agency_id, name, slug, country_id, description, images json, seo json |
| `tours` | id, agency_id, title, slug, summary, description, base_price, currency, duration_days, images json, inclusions json, exclusions json, status, seo json |
| `tour_destination` | tour_id, destination_id (pivot) |
| `tour_itineraries` | id, tour_id, day_no, title, description, meals, accommodation |
| `tour_departures` | id, tour_id, departs_on, returns_on, price_override, seats_total, seats_booked, status |
| `tour_addons` | id, tour_id, name, price, type |
| `tour_bookings` | id, booking_id, tour_id, tour_departure_id, adults, children, infants, travelers json, addons json, status | detail under header |

### 5.6 Hajj / Umrah / Ziyarah (new schema, Haramain workflow)
| Table | Key columns |
|-------|-------------|
| `packages` | id, agency_id, **type**(hajj/umrah/ziyarah), category, title, slug, duration_days, hotel_makkah, hotel_madinah, hotel_other, base_price, currency, rating, description, inclusions json, images json, is_featured, status, seo json |
| `package_departures` | id, package_id, departs_on, returns_on, price_override, seats_total, seats_booked, status |
| `package_rooms` | id, package_id, room_type(quad/triple/double/single), price | per-occupancy pricing |
| `package_registrations` | id, booking_id, package_id, package_departure_id, group_id(nullable), lead(bool), full_name, cnic/passport fields, gender, dob, phone, address, mahram_name(nullable), room_type, **status**(pending/under_review/approved/rejected/completed), admin_notes | documents via `documents`; payment via header |
| `package_groups` | id, package_departure_id, name, leader_user_id, notes | family/group booking (ported "rombongan") |

> De-Indonesianized: no `NIK`, `golongan_darah`, `transfer_bca/mandiri/bni`. Midtrans removed; payment flows through the unified payment layer. Ziyarah is simply `type=ziyarah`.

### 5.7 Visa (new, Haramain doc/approval pattern)
| Table | Key columns |
|-------|-------------|
| `visa_types` | id, agency_id, country_id, name, entry_type(single/multiple), validity_days, processing_days, fee, currency, required_documents json, description, status, seo json |
| `visa_applications` | id, booking_id, visa_type_id, country_id, applicant_name, passport_no, passport_expiry, nationality, dob, travel_date, **status**(draft/submitted/under_review/approved/rejected/issued), admin_notes, reviewed_by, reviewed_at | documents via `documents` |

### 5.8 Payments / wallet / refunds / invoices
| Table | Key columns |
|-------|-------------|
| `payments` | id, agency_id, booking_id, user_id, **gateway**(jazzcash/easypaisa/safepay/nayapay/payfast/raast/manual/wallet), amount, currency, **status**(pending/completed/failed/refunded), gateway_txn_id, gateway_reference, payload json, **proof_document_id**(nullable, manual), verified_by, verified_at, paid_at |
| `refunds` | id, booking_id, payment_id, amount, reason, **status**(requested/approved/rejected/processing/completed/failed), provider_refund_ref, requested_by, approved_by, processed_at | capability-gated |
| `wallets` | id, user_id(unique), agency_id, balance, currency | ported FlyGasal concept |
| `wallet_transactions` | id, wallet_id, type(topup/debit/refund/adjustment), amount, balance_after, booking_id(nullable), reference | (or reuse `transactions`) |
| `invoices` | id, booking_id, number(unique), subtotal, tax, discount, total, currency, status, pdf_path, issued_at |
| `markup_rules` | id, agency_id, product_type, provider(nullable), match json, type(percentage/fixed), value, priority, active | drives `PricingService` |
| `commissions` | id, agency_id, booking_id, base, rate, amount, status | earned-commission record (B2B-ready) |

### 5.9 Documents / CMS / SEO / notifications
| Table | Key columns |
|-------|-------------|
| `documents` | id, agency_id, **documentable_type/id**(polymorphic), category(passport/cnic/photo/visa/vaccine/payment_proof/voucher/ticket/other), disk, path, original_name, mime, size, uploaded_by, status, verified_by, verified_at | **private disk**, signed-URL access |
| `pages` | id, agency_id, title, slug, body, seo json, status | CMS |
| `menus`,`menu_items` | nav structure | CMS |
| `banners` | id, agency_id, title, image, link, position, active, dates | homepage/promos |
| `seo_meta` | id, metaable_type/id, title, description, keywords, og json, schema json | polymorphic SEO |
| `notifications` | Laravel default (uuid, type, notifiable, data json, read_at) | DB channel |

### 5.10 Relationship overview (core money flow)

```mermaid
erDiagram
    AGENCIES ||--o{ USERS : has
    AGENCIES ||--o{ BOOKINGS : scopes
    USERS ||--o{ BOOKINGS : places
    USERS ||--|| WALLETS : owns
    BOOKINGS ||--o| FLIGHT_BOOKINGS : detail
    BOOKINGS ||--o| HOTEL_BOOKINGS : detail
    BOOKINGS ||--o| CAR_BOOKINGS : detail
    BOOKINGS ||--o| TOUR_BOOKINGS : detail
    BOOKINGS ||--o| VISA_APPLICATIONS : detail
    BOOKINGS ||--o| PACKAGE_REGISTRATIONS : detail
    BOOKINGS ||--o{ PAYMENTS : paid_by
    BOOKINGS ||--o{ REFUNDS : refunded_by
    BOOKINGS ||--o| INVOICES : billed_by
    BOOKINGS ||--o{ TRANSACTIONS : ledger
    PAYMENTS ||--o| REFUNDS : reversed_by
    FLIGHT_BOOKINGS ||--o{ FLIGHT_BOOKING_PASSENGERS : carries
    FLIGHT_BOOKINGS ||--o{ FLIGHT_BOOKING_SEGMENTS : has
    VISA_APPLICATIONS ||--o{ DOCUMENTS : uploads
    PACKAGE_REGISTRATIONS ||--o{ DOCUMENTS : uploads
```

---

## 6. Service / provider architecture

**Interfaces (contracts):**
```php
FlightProviderInterface:  search(), priceCheck(), book(), ticket(), cancel(), refund(), retrieve()
HotelProviderInterface:   search(), details(), (book()/cancel() -> UnsupportedFlowException for now)
CarProviderInterface:     search(), details(), (book()/cancel() -> UnsupportedFlowException for now)
PaymentGatewayInterface:  (pak-pay's GatewayDriver: checkout, charge, verifyCallback, refund, status)
```
**Resolution:** `config/travel.php` lists providers + the default per product. A `FlightProviderManager` (etc.) resolves the class by key. Controllers/services depend on the **interface**, never a concrete provider.

```php
// config/travel.php (shape)
'flight' => ['default' => 'pkfare', 'providers' => ['pkfare' => PKFareFlightProvider::class, 'amadeus' => AmadeusFlightProvider::class]],
'hotel'  => ['default' => 'rapidapi', 'providers' => ['rapidapi' => RapidApiHotelProvider::class]],
'car'    => ['default' => 'rapidapi', 'providers' => ['rapidapi' => RapidApiCarProvider::class]],
```
**Adding a provider later** = implement the interface + add one config line. No controller/service change.

**Orchestration services** hold business logic (markup, booking state machine, wallet, refunds) and call providers via interfaces. No HTTP in services; all provider HTTP stays in `app/Providers/Travel/*`.

**Queues/jobs:** `SyncHotelsJob`/`SyncCarsJob` (search caching), `IssueTicketJob` + PKFare webhook processing, `GenerateInvoiceJob`, `GenerateVoucherJob`, `SendNotificationJob`, `ProcessRefundJob`. Slow provider calls run async; search can stream/poll.

---

## 7. Payment architecture

- **pak-pay** installed as a Composer dependency = the `PaymentGatewayInterface` layer (JazzCash, Easypaisa, Safepay, NayaPay, PayFast, Raast).
- **`PaymentService`** is the single app-side entry point. It: computes amount from the booking, selects a gateway, calls pak-pay's driver (`checkout`/`charge`), records a `payments` row, and on callback (`verifyCallback`) updates `payments` + `bookings.payment_status` + writes a `transactions` ledger row.
- **Gateway methods beyond pak-pay:** `manual` (bank transfer → upload proof `document` → admin verifies → `payments.verified_at`) and `wallet` (debit `wallets`).
- **Webhooks/callbacks:** dedicated signature-verified endpoints (pak-pay verifies with `hash_equals` + replay protection). PKFare has its own ticket/refund webhooks (ported from flygasal).
- **Refunds:** `RefundService` checks capability first — calls the gateway/provider `refund()`; if it throws `UnsupportedFlowException`, the refund stays `manual` (admin processes offline, records `refunds` row). Never faked.
- **Invoices:** `InvoiceService` → dompdf → `invoices.pdf_path`, downloadable via signed URL.

---

## 8. Flight architecture

Port flygasal end-to-end behind `FlightProviderInterface`:
1. **Search** → `PKFareFlightProvider::search()` (cached, queued where slow) → normalized DTOs.
2. **Price check** → `priceCheck()` (precise pricing + ancillaries) → `PricingService` applies markup.
3. **Book** → `BookingService` creates `bookings`(type=flight) + `flight_bookings` + passengers/segments; provider `book()` returns PNR/order_num.
4. **Ticket** → `ticket()` (PKFare `ticketOrder`); async issuance confirmed via **ticket-issuance webhook** → fills `flight_booking_segment_tickets`.
5. **Cancel/refund** → `cancel()` / provider refund + `refund-result` webhook.
6. **History** → list `bookings` where type=flight for the user.

Amadeus can be added later as a second `FlightProviderInterface` implementation (just-travel's token manager is the starting point); search-only until booking is wired.

---

## 9. Hotel / car provider architecture

- **Now (search-only):** `RapidApiHotelProvider`/`RapidApiCarProvider` implement `search()`/`details()` (ported from `RapidApiService`); optional catalog caching via `SyncHotelsJob`/`SyncCarsJob` into `hotels`/`cars`.
- **`book()`/`cancel()` throw `UnsupportedFlowException`** today; `hotel_bookings`/`car_bookings` tables already exist so enabling a booking-capable provider later is: implement the two methods + flip the config default. **No schema or restructuring change.**
- UI can still create an **enquiry/manual booking** (admin confirms offline) using the same header + detail tables if you want bookings before an API supports them.

---

## 10. Tour workflow

Browse `tours` → pick `tour_departure` (seats checked) → `BookingService` creates `bookings`(type=tour) + `tour_bookings` (travelers + addons) → `PricingService` (markup) → `PaymentService` (gateway/wallet/manual) → on paid: seats decremented, `InvoiceService` issues invoice, confirmation notification. Admin manages tours/itineraries/departures/addons in Filament.

## 11. Hajj / Umrah / Ziyarah workflow

Browse `packages`(type) → select `package_departure` + `package_room` → register pilgrim(s), optionally as a `package_group` (family) → `bookings`(type=package) + `package_registration`(status=pending) → upload required `documents` (passport, photo, vaccine) → **admin approval** (pending → under_review → approved/rejected, `admin_notes`) → payment (deposit/partial supported via multiple `payments`) → confirmation + voucher. Refunds via `RefundService` (manual-capable).

## 12. Visa workflow

Pick `visa_type` (country) → see `required_documents` → create `visa_application`(status=draft) + `bookings`(type=visa) → upload `documents` → submit → **admin review** (submitted → under_review → approved/rejected → issued) with status-change **notifications** to customer → pay fee → track status in customer panel.

## 13. Booking & refund architecture (unified)

- **State machine on `bookings.status`:** pending → confirmed → completed, with cancelled/failed branches; `payment_status` tracked separately (unpaid/partial/paid/refunded).
- **`BookingService`** is the only writer of booking headers; each product has a detail writer. This prevents duplicate/divergent booking logic across modules.
- **`RefundService`:** request → approve (admin, permission `refunds.process`) → execute (gateway/provider if capable, else manual) → `refunds.status=completed` + ledger entry + `bookings.payment_status=refunded`. Capability-gated; partial refunds supported (amount).

## 14. Notification architecture

Laravel Notifications, **database + mail** channels (SMS/WhatsApp addable as channels later). Domain **events** (`BookingConfirmed`, `PaymentReceived`, `VisaStatusChanged`, `RegistrationApproved`, `RefundProcessed`, `TicketIssued`) → queued notifications. Customer sees them in the SPA; admin broadcasts possible via Filament. Replaces Haramain's bespoke `Notifikasi`.

## 15. File / document storage

- **Private disk** (`storage/app/private`, S3-ready) for all sensitive uploads — never public.
- Polymorphic `documents` table; access only via **signed URLs** + a `DocumentPolicy` (owner or staff with permission).
- Secure upload validation (mime/size/extension allowlist, randomized names), virus-scan hook point.
- Generated artifacts (invoices, vouchers, tickets PDFs) stored the same way and served via signed URLs.

## 16. Admin architecture (Filament 3)

- Single panel at `/admin`, permission-gated (spatie). Resources: Dashboard (widgets), Users, Staff, Roles & Permissions, Flights/Bookings, Hotels, Cars, Tours (+itineraries/departures), Packages (Hajj/Umrah/Ziyarah) + Registrations (approval actions), Visa Types + Applications (review actions), Payments, Refunds, Invoices, Commissions, Markup Rules, Reports, CMS (Pages/Menus/Banners), SEO Settings, API Credentials (settings), Notifications, Audit Logs.
- Approval/review workflows implemented as Filament **actions** that transition status + fire notifications.

## 17. Customer architecture (Inertia + React)

- Inertia 2 + React + Tailwind SPA on the `web` guard. Pages: Home/CMS, Flight/Hotel/Car search + results, Tour catalog + booking, Package (Hajj/Umrah/Ziyarah) + registration, Visa apply + track, Checkout (gateway/wallet/manual), Dashboard (bookings, documents, wallet, invoices/vouchers/tickets, profile).
- Shared React components (search widgets, booking cards) built once; responsive desktop/tablet/mobile.

## 18. CMS & SEO

- CMS: `pages`, `menus`, `banners`, `settings` managed in Filament.
- SEO: polymorphic `seo_meta` (title/description/keywords/OG/schema) on tours/packages/visa/pages; slug-based routes; generated `sitemap.xml` + `robots.txt`; schema.org JSON-LD rendered in React; editable SEO settings in admin.

## 19. Audit logging

spatie/laravel-activitylog on all admin-managed models + auth events + payment/refund/approval actions → `activity_log`, surfaced in a Filament resource.

## 20. Multi-agency / B2B extensibility (how, without restructuring)

- `agencies` table + `agency_id` **already present** on users, bookings, payments, wallets, markup_rules, commissions, catalog (tours/packages/visa_types), CMS.
- Today: one seeded agency; `agency_id` defaults to it. No tenant scope applied.
- To enable multi-agency later: (a) assign agents the `agent` role, (b) add a `BelongsToAgency` global scope + middleware that sets the current agency, (c) expose agency-scoped markup/commission already modeled. **Additive only — no table rewrites, no data backfill beyond setting agency_id (already defaulted).**

---

## 21. Migration plan (ordered)

> Dependency-ordered; each is a standard Laravel migration. Reference-data seeders in brackets.

**Batch 1 — foundation**
1. `agencies` [+ seed platform agency]
2. `create_users_table` (extended: agency_id, phone, status, google_id, avatar, locale, 2FA)
3. `password_reset_tokens`, `sessions`, `cache`, `jobs`, `failed_jobs`
4. `personal_access_tokens` (Sanctum)
5. spatie permission tables [+ seed roles/permissions]
6. `activity_log` (activitylog)
7. `settings`

**Batch 2 — reference data**
8. `countries` [seed] · 9. `airports` [seed] · 10. `airlines` [seed]

**Batch 3 — booking core**
11. `bookings` · 12. `transactions`

**Batch 4 — flight**
13. `flight_bookings` · 14. `flight_booking_passengers` · 15. `flight_booking_segments` · 16. `flight_booking_segment_tickets`

**Batch 5 — hotel/car**
17. `hotels` · 18. `cars` · 19. `hotel_bookings` · 20. `car_bookings`

**Batch 6 — tours**
21. `destinations` · 22. `tours` · 23. `tour_destination` · 24. `tour_itineraries` · 25. `tour_departures` · 26. `tour_addons` · 27. `tour_bookings`

**Batch 7 — packages (Hajj/Umrah/Ziyarah)**
28. `packages` · 29. `package_departures` · 30. `package_rooms` · 31. `package_groups` · 32. `package_registrations`

**Batch 8 — visa**
33. `visa_types` · 34. `visa_applications`

**Batch 9 — payments/wallet/refunds/invoices/pricing**
35. `wallets` · 36. `wallet_transactions` · 37. `payments` · 38. `refunds` · 39. `invoices` · 40. `markup_rules` · 41. `commissions`

**Batch 10 — documents/CMS/SEO/notifications**
42. `documents` · 43. `pages` · 44. `menus` · 45. `menu_items` · 46. `banners` · 47. `seo_meta` · 48. `notifications`

**Seeders:** AgencySeeder, RolePermissionSeeder, SuperAdminSeeder, Country/Airport/Airline seeders, SettingsSeeder, DemoCatalogSeeder (optional).

---

## 22. Config / `.env` keys (no secrets committed)

```
APP_* , DB_* , QUEUE_CONNECTION=database|redis , FILESYSTEM_DISK=local (private)
# Flight
PKFARE_API_BASE_URL= , PKFARE_API_KEY= , PKFARE_API_SECRET=
AMADEUS_CLIENT_ID= , AMADEUS_CLIENT_SECRET=            # future
# Hotel/Car
RAPIDAPI_KEY= , RAPIDAPI_HOST=
# Payments (pak-pay)
JAZZCASH_* , EASYPAISA_* , SAFEPAY_* , NAYAPAY_* , PAYFAST_* , RAAST_*
# Auth
GOOGLE_CLIENT_ID= , GOOGLE_CLIENT_SECRET= , GOOGLE_REDIRECT_URI=
# Mail / notifications
MAIL_*
```
`config/travel.php` holds the provider registry + defaults; `config/pak-pay.php` published from the package. Credentials resolved via `config()` only.

---

## 23. Review checklist (sign off before Phase 3)

- [ ] Unified `bookings` header + per-product detail model approved (vs. separate per-module booking tables).
- [ ] Flight tables ported from flygasal as specified (header split confirmed).
- [ ] Hotels/cars search-only with booking tables pre-created — approved.
- [ ] Hajj/Umrah/Ziyarah + Visa use `documents` + approval workflow + the header for payment — approved.
- [ ] pak-pay as Composer dep wrapped by `PaymentService`; manual + wallet gateways — approved.
- [ ] Filament admin + Inertia/React customer (two stacks, one app) — approved.
- [ ] Single-agency now with `agency_id` everywhere for later multi-agency — approved.
- [ ] Any table/column you want added, renamed, or removed before I generate migrations.

---

*Phase 2 design complete. Phase 3 (fresh Laravel 12 project, packages, migrations, seeders, models, then module-by-module porting) begins only after you review/approve this plan.*
