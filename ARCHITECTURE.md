# ARCHITECTURE — Unified Travel Agency Platform

> Full rationale and per-repo analysis live in [`PHASE1-ANALYSIS.md`](PHASE1-ANALYSIS.md) and [`PHASE2-ARCHITECTURE.md`](PHASE2-ARCHITECTURE.md). This file is the canonical, condensed system architecture; the table-by-table schema is in [`DATABASE-PLAN.md`](DATABASE-PLAN.md).

## 1. Stack & base
- **Laravel 12**, PHP 8.4, MySQL 8 in prod / SQLite in local dev.
- Auth: **Sanctum 4** + session; **spatie/laravel-permission** (RBAC); **spatie/laravel-activitylog** (audit).
- Admin: **Filament 3** (Livewire) at `/admin`.
- Customer UI: **Inertia 2 + React 18 + Vite + Tailwind** — font **Outfit**, 3-colour professional palette.
- PDF: **barryvdh/laravel-dompdf** (invoices, vouchers, tickets).
- Payments: **pak-pay** (Composer package) as the gateway driver layer.
- Queues: database (Redis-ready).

## 2. Modular layout
```
app/Contracts/          FlightProviderInterface, HotelProviderInterface, CarProviderInterface
app/Providers/Travel/   PKFareFlightProvider, AmadeusFlightProvider(stub), RapidApiHotelProvider, RapidApiCarProvider
app/Support/Providers/   *ProviderManager (resolve from config/travel.php)
app/Services/           BookingService, RefundService, PricingService, PaymentService, WalletService,
                        DocumentService, InvoiceService, VoucherService, NotificationService
app/Models/<Domain>/    Flight/, Hotel/, Car/, Tour/, Package/, Visa/, Payment/, Cms/
app/Jobs/               Sync*, IssueTicket, Generate(Invoice|Voucher), SendNotification, ProcessRefund
app/Http/Controllers/   Api/ (Sanctum)  Web/ (Inertia)  Webhooks/ (PKFare + gateways)
app/Filament/           Admin resources, pages, widgets
config/travel.php       provider registry + default provider per product
```

## 3. Core principles
1. **One order model.** Every paid action → one `bookings` header + one product-detail row. Payments/refunds/invoices/ledger attach to the header → identical for all products.
2. **Providers behind interfaces**, resolved from `config/travel.php`. New provider = new class + one config line.
3. **Capability honesty.** Unsupported ticket/cancel/refund throws `UnsupportedFlowException`; never faked.
4. **Agency-aware now.** `agencies` seeded (1 row); `agency_id` on all tenant tables → multi-agency later is additive (global scope), no backfill.
5. **Secrets only in `.env`/`config()`**; never in frontend.

## 4. Auth & authorization
- Single `users` table (customer/staff/admin/future agent). Guards: `web` (Inertia + Filament), `sanctum` (API/mobile). Google via Socialite.
- Roles: `super_admin`, `admin`, `staff`, `agent`(reserved), `customer`. Granular permissions per module/action; Policies enforced in both Filament and API.

## 5. Provider & service architecture
- `FlightProviderInterface`: search, priceCheck, book, ticket, cancel, refund, retrieve.
- `HotelProviderInterface` / `CarProviderInterface`: search, details (book/cancel → `UnsupportedFlowException` until a booking-capable API is wired; booking tables already exist).
- `PaymentGatewayInterface`: pak-pay's `GatewayDriver` (checkout, charge, verifyCallback, refund, status).
- Orchestration services hold business logic (markup/commission, booking state machine, wallet, refunds); **no HTTP in services** — all external HTTP in `app/Providers/Travel/*`.

## 6. Payments
- `PaymentService` = single entry point: compute amount → select gateway (pak-pay driver | `manual` bank-transfer-with-proof | `wallet`) → record `payments` → on verified callback update `payments` + `bookings.payment_status` + write `transactions` ledger.
- Refunds via `RefundService` (capability-gated, partial supported). Invoices via dompdf → private disk + signed URL.

## 7. Flight lifecycle
search → priceCheck(+markup) → book (`bookings`+`flight_bookings`+passengers/segments) → ticket (PKFare `ticketOrder`, confirmed by ticket-issuance webhook → `flight_booking_segment_tickets`) → cancel/refund (refund-result webhook) → history. Amadeus added later as a 2nd provider.

## 8. Hotel/Car
RapidAPI search/details now; `book()/cancel()` throw UnsupportedFlow; `hotel_bookings`/`car_bookings` tables exist so enabling a real provider = implement 2 methods + flip config. Manual/offline booking supported via the header model.

## 9. Tour / Hajj-Umrah-Ziyarah / Visa
- Tour: catalog → departure (seats) → `tour_bookings` → pay → invoice.
- Package: `packages`(type hajj/umrah/ziyarah) → departure+room → `package_registrations` (+ group/mahram) → upload docs → **admin approval** → pay (deposit/partial) → voucher.
- Visa: `visa_types`(country) → `visa_applications` (multi-applicant) → upload docs → status workflow (pending→under_review→needs_correction→processing→approved/rejected→completed) → customer notifications → downloadable docs.

## 10. Cross-cutting
- **Documents:** polymorphic `documents`, **private disk**, signed-URL + `DocumentPolicy`, mime/size allowlist.
- **Notifications:** Laravel notifications (database+mail), queued, fired by domain events.
- **CMS/SEO:** `pages`/`menus`/`banners`/`settings` in Filament; polymorphic `seo_meta`; sitemap.xml + robots.txt; JSON-LD in React.
- **Audit:** activitylog on admin/auth/payment/refund/approval actions.
- **Security:** CSRF, Sanctum, rate limiting (auth/search/webhooks), signed URLs, encrypted gateway credentials in settings where stored in DB.

## 11. Multi-agency path (future)
`agencies` + `agency_id` already present everywhere → add `BelongsToAgency` global scope + agency-resolving middleware + give agents the `agent` role. Additive only.
