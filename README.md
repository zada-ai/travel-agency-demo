# Unified Travel Agency Management & Booking Platform

One production-oriented Laravel application that unifies flights, hotels, cars, tours,
Hajj/Umrah/Ziyarah, and visa services with payments, a Super Admin panel, and a
React customer frontend. Built by consolidating four cloned repositories into one clean
codebase (not a blind merge — see the analysis and architecture docs).

> The live application is in **[`platform/`](platform/)**. The original cloned repos
> (`just-travel`, `Haramain-Tour`, `flygasal-api`, `pak-pay`) are kept for reference and porting.

## Documentation
| Doc | What it covers |
|---|---|
| [PHASE1-ANALYSIS.md](PHASE1-ANALYSIS.md) | Per-repo analysis, reuse/don't-reuse, conflicts |
| [ARCHITECTURE.md](ARCHITECTURE.md) | System architecture (condensed) |
| [PHASE2-ARCHITECTURE.md](PHASE2-ARCHITECTURE.md) | Full architecture + per-module design |
| [DATABASE-PLAN.md](DATABASE-PLAN.md) | Schema, relationships, migration order |
| [API-INTEGRATION.md](API-INTEGRATION.md) | Providers & gateways, capabilities, how to add more |
| [DEPLOYMENT.md](DEPLOYMENT.md) | Hostinger/cPanel deployment |

## Stack
Laravel 12 · PHP 8.4 · MySQL (SQLite in dev) · Sanctum · spatie/laravel-permission ·
spatie/laravel-activitylog · Filament 3 (admin) · Inertia + React + Vite + Tailwind
(customer SPA, **Outfit** font, teal/amber/slate palette) · dompdf · pak-pay (payments).

## Architecture in one paragraph
Every money-bearing action (flight/hotel/car/tour/visa/package) creates **one `bookings`
header + one product-detail row**, so payments, refunds, invoices and the ledger behave
identically across products. External APIs sit behind **interfaces** resolved from
`config/travel.php` (add a provider = a class + one line). Providers that can't ticket,
cancel or refund throw `UnsupportedFlowException` — nothing is faked. Single `agency_id`
on every tenant table keeps the door open to multi-agency/B2B with no rewrite.

## Quick start (local, SQLite)
```bash
cd platform
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed          # schema + agency, roles/permissions, super admin
npm install && npm run dev          # customer frontend (Vite)
php artisan serve
```
- Customer site: `http://localhost:8000`
- Super Admin: `http://localhost:8000/admin` (`admin@example.com` / `password` from `.env` — change it)

## Modules & status
| Module | Backend | Admin (Filament) | Customer page | Notes |
|---|---|---|---|---|
| Flights | ✅ PKFare ported (search→book→ticket→cancel) + webhooks | ✅ Bookings + voucher | ✅ search + **select + passengers + checkout** | book/ticket attempted post-payment; never faked |
| Hotels | ✅ RapidAPI search | ✅ | ✅ **search UI** (honest: enquiry, no fake book) | booking tables ready; provider has no booking API |
| Cars | ⚠️ honest placeholder | ✅ | — | host has no car endpoint |
| Tours | ✅ full schema + booking submission | ✅ | ✅ list + detail + **book** | built from scratch |
| Hajj/Umrah/Ziyarah | ✅ packages + registration + approval | ✅ | ✅ list + detail + **register** + **doc upload** | de-Indonesianized from Haramain |
| Visa | ✅ types + application + status workflow | ✅ + **doc verify/reject** | ✅ list + detail + **apply** + **doc upload** | built from scratch |
| Documents | ✅ private-disk storage, streamed downloads, ownership-gated | ✅ reviewer verify/reject | ✅ upload + checklist on booking page | passport/photo/payment-proof etc. |
| Payments | ✅ pak-pay (JazzCash/Easypaisa/Safepay/NayaPay) + manual + wallet + callback/webhook routes | ✅ Payments/Refunds/Invoices | ✅ **unified checkout** | PayFast/Raast upstream-scaffold |
| Invoices | ✅ auto-issued on full payment + **dompdf PDF** (branded) | ✅ PDF download action | ✅ download from booking page | number INV-YYYY-XXXXXX |
| Vouchers / e-tickets | ✅ **dompdf PDF** per booking type (branded) | ✅ voucher action | ✅ download when confirmed | flight shows PNR only when truly issued |
| RBAC / Audit | ✅ spatie permission + activitylog | ✅ Users/Agencies | — | super_admin bypass |
| Auth | ✅ Sanctum + session + **Google (Socialite)** | — | ✅ login/register | |
| Customer SPA | ✅ Inertia/React, branded (Outfit + teal/amber/slate) | — | ✅ landing + flights + hotels + catalog + booking + checkout + doc upload + PDF vouchers + my-bookings | polish + more tests |

**Tests:** `php artisan test` → **51 passing** (166 assertions). Secrets are never hardcoded —
all provider/gateway credentials come from `.env`. See each phase doc for the decision log.
