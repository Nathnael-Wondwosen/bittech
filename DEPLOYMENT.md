# Deployment guide

This guide assumes a Linux server (VPS or a cPanel host with SSH) running PHP-FPM and Nginx or Apache.

## 1. Server requirements

- PHP **8.2+** with these extensions: `bcmath ctype curl dom fileinfo gd (or imagick) intl mbstring openssl pdo_mysql tokenizer xml zip exif`
- MySQL **8.0+** (or MariaDB 10.6+)
- Composer 2, Git
- Node 20+ (optional). Without Node, build locally and upload `public/build/`.
- An HTTPS certificate, for example from Let's Encrypt
- PHP settings: `upload_max_filesize = 20M`, `post_max_size = 25M`, `memory_limit = 256M` (needed for image conversion)

The app needs **no queue worker and no cron job**, because image conversions and e-mails are handled inside the web request.

## 2. First install

```bash
cd /var/www
git clone <repository-url> bittech
cd bittech

cp .env.example .env
nano .env
```

Set these values in `.env`:

| Key | Production value |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://your-domain.com` |
| `LOG_LEVEL` | `warning` |
| `DB_*` | the server's database and user (strong password) |
| `SESSION_SECURE_COOKIE` | `true` |
| `TRUSTED_PROXIES` | `*` if behind Cloudflare or a load balancer, otherwise empty |
| `MAIL_*` | SMTP details from the e-mail provider (see section 5) |
| `ADMIN_EMAIL` / `ADMIN_PASSWORD` | the first admin's login (remove after first sign-in) |

Then run:

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force        # settings, categories, services, first admin — ONCE only
php artisan storage:link
npm ci && npm run build            # or upload public/build from your machine
php artisan optimize
php artisan filament:optimize
```

> **Run `db:seed` only on the first install.** Running it again resets the four services to their original text.

### Permissions

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

### Web server

- **Nginx:** use [`deploy/nginx.conf`](deploy/nginx.conf) and adjust the domain and the PHP-FPM socket.
- **Apache / cPanel:** point the domain's document root at the **`public/`** folder. Laravel's `public/.htaccess` handles the rewrites. Never serve the project root, because that would expose `.env`.

Then get a certificate with `sudo certbot --nginx -d your-domain.com -d www.your-domain.com`.

## 3. After the first install

1. Sign in at `https://your-domain.com/admin`, change the admin password (top-right menu → Profile) and remove `ADMIN_PASSWORD` from `.env`.
2. **Website settings:** enter the real phone, WhatsApp, e-mail, address and map coordinates. The seeded values are placeholders.
3. Add the real vehicles with photos, and a cover photo for each service.
4. Create a staff account for each employee (Staff accounts). Don't share the admin login.
5. Submit a test booking and a test contact message, and check that the e-mails arrive.
6. Submit `https://your-domain.com/sitemap.xml` in Google Search Console.

## 4. Updating

Push to `main`, then on the server:

```bash
cd /var/www/bittech
bash deploy/deploy.sh
```

The script puts the site in maintenance mode, pulls the code, installs dependencies, builds assets, migrates and re-caches, then brings the site back up even if a step fails. It resets the code to `origin/main`, so never edit files directly on the server. Uploaded photos (`storage/app/public`) and `.env` are not touched.

## 5. E-mail

Booking requests, booking receipts and contact messages are sent to the e-mail address set under Website settings, and to the customer when they gave one. Use any SMTP provider (the company mail host, Gmail Workspace, Brevo, Mailgun and so on):

```
MAIL_MAILER=smtp
MAIL_HOST=smtp.provider.com
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS="no-reply@your-domain.com"
```

Then run `php artisan config:cache`. Set up SPF/DKIM for the sending domain so the e-mails don't land in spam.

## 6. Backups

Back up two things daily:

- **Database:** `mysqldump --single-transaction -u bittech -p bittech | gzip > /backups/bittech-$(date +%F).sql.gz`
- **Uploaded photos:** `storage/app/public/`

Keep copies off the server. Most hosts provide automated backups, so turn them on.

## 7. Checklist before going live

- [ ] `APP_ENV=production`, `APP_DEBUG=false`
- [ ] HTTPS works and `http://` redirects to it
- [ ] `https://your-domain.com/.env` returns 404 or 403
- [ ] `https://your-domain.com/up` returns 200 (health check)
- [ ] Real contact details are set in Website settings
- [ ] A test booking appears in the admin and its e-mail is received
- [ ] Database and photo backups are scheduled
- [ ] `ADMIN_PASSWORD` has been removed from `.env`

## Troubleshooting

| Symptom | Fix |
|---|---|
| 500 error after deploy | `tail -n 50 storage/logs/laravel-*.log`; often permissions (see above) |
| Photos don't show | `php artisan storage:link`; check that `APP_URL` matches the domain |
| Styles missing | `public/build` is missing: run `npm run build` or upload it |
| Admin styles missing | `php artisan filament:assets` |
| Changes to `.env` ignored | `php artisan config:cache` (or `optimize`) |
| Wrong client IP / HTTPS loop behind Cloudflare | set `TRUSTED_PROXIES=*`, then `php artisan config:cache` |
