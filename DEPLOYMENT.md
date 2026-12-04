# DEPLOYMENT — Hostinger / cPanel (shared or VPS)

The app lives in `platform/`. Below is a production checklist for Hostinger/cPanel.
For a VPS you can additionally run a real queue worker and scheduler via systemd/supervisor.

## 1. Requirements
- PHP **8.2+** (8.4 fine), extensions: `pdo_mysql`, `mbstring`, `openssl`, `bcmath`, `ctype`, `fileinfo`, `json`, `tokenizer`, `curl`, `gd` (PDFs/images).
- MySQL 8 / MariaDB 10.6+.
- Composer 2, Node 18+ (to build assets — build locally if the host lacks Node).

## 2. Build assets (locally or in CI, then upload)
```bash
cd platform
composer install --no-dev --optimize-autoloader
npm ci && npm run build        # compiles the React/Inertia + Filament assets into public/build
```

## 3. Upload
- Upload `platform/` above the web root.
- Point the domain's document root to `platform/public`.
- If you cannot move files above web root on shared hosting, use the standard Laravel public-html split (edit `index.php` paths) — documented in Laravel deployment guides.

## 4. Environment
```bash
cp .env.example .env
php artisan key:generate
# Edit .env: APP_ENV=production, APP_DEBUG=false, APP_URL=https://yourdomain
# DB_CONNECTION=mysql + DB_HOST/DB_DATABASE/DB_USERNAME/DB_PASSWORD
# Fill provider + gateway credentials. Set PAKPAY_MODE=production when live.
```

## 5. Database
```bash
php artisan migrate --force
php artisan db:seed --class=Database\\Seeders\\DatabaseSeeder --force   # agency, roles/permissions, super admin
# then seed reference/catalog data as needed
```

## 6. Storage & documents
```bash
php artisan storage:link
```
- Customer documents (passports, CNICs, payment proofs) live on the **private** disk (`storage/app/private`) and are served only through signed URLs + policy checks — never from `public/`.
- For scale, set `FILESYSTEM_DISK=s3` and fill the `AWS_*` keys; the `documents` table stores the disk per file.

## 7. Caching (production)
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan filament:optimize
```

## 8. Queues (slow API calls, PDFs, notifications)
- **cPanel:** add a cron that processes the queue every minute:
  ```
  * * * * * cd /home/USER/platform && php artisan queue:work --stop-when-empty --max-time=55 >> /dev/null 2>&1
  ```
- **VPS:** run `php artisan queue:work` under supervisor/systemd instead.

## 9. Scheduler
Add one cron entry (drives all scheduled tasks, e.g. catalog sync, cleanup):
```
* * * * * cd /home/USER/platform && php artisan schedule:run >> /dev/null 2>&1
```

## 10. Payment & webhook URLs
- Set each gateway's return/callback URL in the provider dashboard to match the `*_RETURN_URL` in `.env`.
- Register PKFare webhook URLs (`/api/pkfare/*`) in the PKFare partner portal.
- Ensure HTTPS (gateways and signature verification require it in production).

## 11. Admin access
- Super Admin panel: `https://yourdomain/admin` (credentials from `SUPERADMIN_EMAIL`/`SUPERADMIN_PASSWORD`).
- **Change the seeded password immediately** in production.

## 12. Security checklist
- `APP_DEBUG=false`, HTTPS enforced, `SESSION_SECURE_COOKIE=true`.
- Gateway secrets only in `.env` (or encrypted `settings` rows). Never in frontend/`VITE_*`.
- Rate limiting on auth/search/webhooks; CSRF on web; Sanctum on API.
- Back up the database before each `migrate --force`.
