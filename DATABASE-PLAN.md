# DATABASE-PLAN — Unified Travel Agency Platform

Normalized MySQL 8 schema (SQLite in dev). All money-bearing products share one `bookings` header + a product-detail table. `agency_id` is on every tenant-scoped table (default = seeded platform agency) for future multi-agency. JSON columns hold provider-specific/raw payloads. Conventions: `id` bigint PK, FKs indexed, `timestamps`, soft-deletes on catalog + bookings.

Detailed column lists are in [`PHASE2-ARCHITECTURE.md` §5](PHASE2-ARCHITECTURE.md). Migration order below is dependency-safe.

## Table groups

### A. Core / tenancy / auth / reference
`agencies`, `users`(+agency_id, phone, status, google_id, avatar, locale, 2FA), `password_reset_tokens`, `sessions`, `cache`, `jobs`, `failed_jobs`, `personal_access_tokens`, spatie `roles/permissions/model_has_*/role_has_permissions`, `activity_log`, `settings`, `countries`, `airports`, `airlines`.

### B. Unified booking core
- `bookings` — agency_id, user_id, reference(unique), booking_type(enum flight|hotel|car|tour|visa|package), status(pending|confirmed|cancelled|completed|failed), payment_status(unpaid|partial|paid|refunded), currency, base_amount, markup_amount, tax_amount, discount_amount, total_amount, contact_*, meta json. softDeletes.
- `transactions` — ledger: agency_id, user_id, booking_id?, amount, currency, type(payment|refund|wallet_topup|wallet_debit|commission), status, payment_gateway_reference, description, transaction_date.

### C. Flight (ported from flygasal)
- `flight_bookings` — booking_id, provider, order_num(unique), pnr, solution_id, fare_type, adt_fare, adt_tax, chd_fare, chd_tax, infants, adults, children, plating_carrier, baggage_info json, raw json.
- `flight_booking_passengers` — flight_booking_id, passenger_index, psg_type, sex, birthday, first/last_name, nationality, card_type, card_num, card_expired_date, ticket_num, associated_passenger_index. unique(flight_booking_id, passenger_index).
- `flight_booking_segments` — flight_booking_id, segment_no, segment_id, airline, equipment, dep/arr_terminal, departure_date, arrival_date, departure, arrival, flight_num, air_pnr, pnr, cabin_class, booking_code. unique(flight_booking_id, segment_no).
- `flight_booking_segment_tickets` — segment_id, passenger_id, ticket_num, status.

### D. Hotel / Car (search cache + booking tables ready)
- `hotels`, `cars` — provider, provider_*_id, descriptive fields, json specs/amenities/images, synced_at (search cache).
- `hotel_bookings` — booking_id, provider, provider_hotel_id, hotel_snapshot json, check_in, check_out, rooms, guests json, rate json, provider_booking_ref?, voucher_path?, status.
- `car_bookings` — booking_id, provider, provider_car_id, pickup/dropoff location+at, rate json, provider_booking_ref?, status.

### E. Tours
`destinations`, `tours`, `tour_destination`(pivot), `tour_itineraries`, `tour_departures`(seats_total/booked), `tour_addons`, `tour_bookings`.

### F. Packages (Hajj/Umrah/Ziyarah)
`packages`(type enum), `package_departures`, `package_rooms`(occupancy pricing), `package_groups`(family), `package_registrations`(status workflow + mahram + admin_notes).

### G. Visa
- `visa_types` — agency_id, country_id, name, entry_type, validity_days, processing_days, fee, currency, required_documents json, status, seo json.
- `visa_applications` — booking_id, visa_type_id, country_id, applicant fields, status(enum pending|under_review|needs_correction|processing|approved|rejected|completed), admin_notes, reviewed_by, reviewed_at. (Multiple applicants = multiple rows under one booking.)

### H. Payments / wallet / refunds / invoices / pricing
`wallets`, `wallet_transactions`, `payments`(gateway incl. manual|wallet, proof_document_id, verified_by/at), `refunds`(capability-gated status workflow), `invoices`(number, pdf_path), `markup_rules`(product_type, provider?, percentage|fixed, priority), `commissions`.

### I. Documents / CMS / SEO / notifications
`documents`(polymorphic, private disk, verified_*), `pages`, `menus`, `menu_items`, `banners`, `seo_meta`(polymorphic), `notifications`(Laravel default).

## Migration order (dependency-safe)
1. agencies → 2. users → 3. framework (password_reset/sessions/cache/jobs/failed_jobs) → 4. personal_access_tokens → 5. spatie permission → 6. activity_log → 7. settings →
8. countries → 9. airports → 10. airlines →
11. bookings → 12. transactions →
13. flight_bookings → 14. flight_booking_passengers → 15. flight_booking_segments → 16. flight_booking_segment_tickets →
17. hotels → 18. cars → 19. hotel_bookings → 20. car_bookings →
21. destinations → 22. tours → 23. tour_destination → 24. tour_itineraries → 25. tour_departures → 26. tour_addons → 27. tour_bookings →
28. packages → 29. package_departures → 30. package_rooms → 31. package_groups → 32. package_registrations →
33. visa_types → 34. visa_applications →
35. wallets → 36. wallet_transactions → 37. payments → 38. refunds → 39. invoices → 40. markup_rules → 41. commissions →
42. documents → 43. pages → 44. menus → 45. menu_items → 46. banners → 47. seo_meta → 48. notifications.

## Seeders
`AgencySeeder` (platform agency, id=1), `RolePermissionSeeder`, `SuperAdminSeeder`, `CountrySeeder`/`AirportSeeder`/`AirlineSeeder`, `SettingsSeeder`, `DemoCatalogSeeder` (optional demo tours/packages/visa types).

## Indexes & keys (highlights)
- `bookings`: index(agency_id, user_id, booking_type, status, payment_status); unique(reference).
- `flight_bookings.order_num` unique; passenger/segment composite uniques (above).
- `payments`: index(booking_id, status, gateway); `refunds`: index(booking_id, status).
- `documents`: index(documentable_type, documentable_id, category).
- catalog slugs unique per agency where applicable.
