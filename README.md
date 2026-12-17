# Bittech General Trading — Website & Rental Admin

Corporate website, vehicle fleet showcase with online booking, and an admin panel
for Bittech General Trading P.L.C.

**Stack:** Laravel 12 · PHP 8.2+ · MySQL 8 · Filament 4 (admin) · Livewire 3 + Alpine · Tailwind 4 (Vite) · Spatie Media Library

## Features

- **Public site:** Home, Services, Vehicles (filters by date availability, category, transmission, seats, rent/sale), vehicle detail pages, Contact (form + map).
- **Booking:** a two-step request form with live pricing (daily, weekly and monthly rates plus an optional driver). Double bookings are blocked with a row lock, and every booking gets a `BT-YYMM-XXXXXX` reference and a signed confirmation page. Unconfirmed requests and no-shows are released automatically by the scheduler (`bookings:expire`).
- **Admin (`/admin`):** bookings workflow (Pending → Confirmed → On rent → Completed / Cancelled), vehicles with photo galleries, categories, services, messages inbox, website settings and staff accounts (admin/staff roles).
- **Security:** policies, mass-assignment guards, honeypot + timing + rate limit on public forms, sanitised rich text, encrypted sessions, security headers, HTTPS enforced in production.
- **Speed:** cached pages, settings and sitemap (flushed automatically on content changes), WebP image conversions, self-hosted fonts, deferred e-mail sending.
- **SEO:** per-page meta tags, Open Graph, JSON-LD, `sitemap.xml`, `robots.txt`.

## Local setup

```bash
cp .env.example .env          # then set DB_PASSWORD
docker compose up -d          # MySQL 8.4 on 127.0.0.1:3306
composer install
php artisan key:generate
php artisan migrate --seed    # local env also seeds 10 demo vehicles
php artisan storage:link
npm install && npm run build  # or: npm run dev
php artisan serve             # http://127.0.0.1:8000  ·  admin: /admin
php artisan schedule:work     # optional: runs the scheduled jobs (booking expiry) locally
```

The first admin comes from `ADMIN_EMAIL` / `ADMIN_PASSWORD` in `.env`. If no password is set, a random one is printed once by the seeder.

## Tests

```bash
php artisan test
```

## Deployment

See [DEPLOYMENT.md](DEPLOYMENT.md). For later updates, run `bash deploy/deploy.sh` on the server.

## Project layout

| Path | Contents |
|---|---|
| `app/Actions/Bookings` | Pricing, booking creation (transaction + lock), status transitions |
| `app/Enums` | Vehicle/booking statuses, listing, fuel, transmission, roles |
| `app/Filament` | Admin resources, settings page, dashboard widgets |
| `app/Livewire` | Vehicle browser, booking form, contact form |
| `app/Support` | Rental quote, cache flushing, deferred notifications |
| `resources/views` | Public site Blade views and components |
| `deploy/` | Deploy script and Nginx config |
