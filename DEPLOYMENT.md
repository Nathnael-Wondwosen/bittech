# Deployment guide

This guide covers two setups:

- **A server with SSH access** (VPS, or cPanel with Terminal/SSH): sections 1–4.
- **cPanel without SSH or Node:** build a zip on your PC and upload it. See [Deploying on cPanel](#deploying-on-cpanel-zip-upload).

## 1. Server requirements

- PHP **8.2+** with these extensions: `bcmath ctype curl dom fileinfo gd (or imagick) intl mbstring openssl pdo_mysql tokenizer xml zip exif`
- MySQL **8.0+** (or MariaDB 10.6+)
- Composer 2, Git
- Node 20+ (optional). Without Node, build locally and upload `public/build/`.
- An HTTPS certificate, for example from Let's Encrypt
- PHP settings: `upload_max_filesize = 20M`, `post_max_size = 25M`, `memory_limit = 256M` (needed for image conversion)

The app needs **no queue worker**, because image conversions and e-mails are handled inside the web request. It needs **one hourly cron job** (see [Scheduled jobs](#scheduled-jobs)); shared cPanel hosting is fine.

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

**Starting photos.** `db:seed` gives the four services their cover photos from `public/images/services`.
After vehicles are added in the admin, `php artisan site:stock-photos` gives every vehicle **without** a photo
a matching picture from `public/images/fleet` (matched by model name: Corolla, Prado, Hilux…).
It never replaces a photo uploaded in the admin, so it is safe to run again. Replace these library photos with
real photos of your own cars as soon as you can.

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

1. Sign in at `https://your-domain.com/admin`, change the admin password (top-right menu → Profile) and remove `ADMIN_PASSWORD` from `.env`. On the same Profile page, turn on **two-step login** (authenticator app such as Google Authenticator or Microsoft Authenticator) and keep the recovery codes somewhere safe. Recommend it to every staff member.
2. **Website settings:** enter the real phone, WhatsApp, e-mail, address and map coordinates. The seeded values are placeholders. Under the **Legal** tab, review the Rental terms and Privacy policy. They are a plain-language starting point and should be checked by the company's lawyer.
3. Add the real vehicles with photos, and a cover photo for each service.
4. Create a staff account for each employee (Staff accounts). Don't share the admin login.
5. Submit a test booking and a test contact message, and check that the e-mails arrive.
6. Submit `https://your-domain.com/sitemap.xml` in Google Search Console.

### Scheduled jobs

The app needs **one cron job**. Every hour it releases cars held by bookings that will never happen (see *What it does* below). Add it once and keep it for as long as the site runs.

**Shared cPanel hosting.** In cPanel, open *Cron Jobs* → *Add New Cron Job*, choose **Once Per Hour** (`0 * * * *`) and use this command:

```
cd /home/<account>/bittech && /opt/cpanel/ea-php82/root/usr/bin/php artisan bookings:expire >> /dev/null 2>&1
```

- **Use the full path to PHP 8.2 or newer.** A plain `php` in cron is often the server's default, older PHP, and the job then fails silently. On most cPanel servers the path is `/opt/cpanel/ea-php82/root/usr/bin/php` (or `ea-php83`, matching what *Select PHP Version* shows). The host's documentation or support can confirm it.
- **Call `bookings:expire` directly, not `schedule:run`.** Shared hosts often block the PHP functions `schedule:run` uses to start jobs, and some don't allow a job every minute. An hourly job is within every host's limits.
- **The server's clock doesn't matter.** The command keeps its own quiet hours: cancellations, and the customer texts that go with them, only happen from 07:00 to 21:59 Addis Ababa time. Night-time runs change nothing; they only confirm the job is alive.
- `>> /dev/null 2>&1` stops cPanel from e-mailing you the output every hour.

**Check that it works:** within an hour, the *Scheduled jobs running* item on the admin dashboard's launch checklist is ticked off. If it isn't, change the end of the command to `>> storage/logs/cron.log 2>&1`, wait for the next hour and read that file in File Manager (a wrong PHP path shows up there). Switch it back afterwards.

**VPS** (or any host with a normal crontab): add `* * * * * cd /var/www/bittech && php artisan schedule:run >> /dev/null 2>&1` with `crontab -e` as the user that owns the app. The scheduler runs `bookings:expire` hourly.

**What it does** (`php artisan bookings:expire`):

- A **pending** request whose pickup date has passed without being confirmed is cancelled.
- A **confirmed** booking that was never handed over is cancelled as a no-show once a full day has passed after the pickup date: pickup on Monday, cancelled on Wednesday morning (`BOOKING_NO_SHOW_DAYS=1`, the default; set it to `null` to keep confirmed bookings until staff act).
- Cars **on rent** are never touched.

Each cancellation goes through the normal workflow: the reason is added to the booking's internal notes, it appears in the activity log, and the customer gets the usual cancellation e-mail/SMS. `php artisan bookings:expire --dry-run` shows what it would cancel, without changing anything.

## 4. Updating

Push to `main`, then on the server:

```bash
cd /var/www/bittech
bash deploy/deploy.sh
```

The script puts the site in maintenance mode, pulls the code, installs dependencies, builds assets, migrates and re-caches, then brings the site back up even if a step fails. It resets the code to `origin/main`, so never edit files directly on the server. Uploaded photos (`storage/app/public`) and `.env` are not touched.

## Deploying on cPanel (zip upload)

Use this when the host has no SSH or no Node.

### On your PC: build the release

Commit your changes, then run:

```powershell
powershell -ExecutionPolicy Bypass -File deploy\build-release.ps1
```

This creates `releases\bittech-<date>-<commit>.zip`. It contains the committed code, production `vendor/`, compiled assets and the Filament assets. It never contains `.env`.

### In cPanel: first install

1. **PHP:** under *Select PHP Version* (or *MultiPHP Manager*), choose **8.2 or newer** and enable the extensions listed in section 1. Under *MultiPHP INI Editor*, set `upload_max_filesize 20M`, `post_max_size 25M`, `memory_limit 256M`.
2. **Database:** in *MySQL Database Wizard*, create a database and a user with all privileges. cPanel adds a prefix to both names, e.g. `acct_bittech`, so note the full names.
3. **Upload:** in *File Manager*, create a folder **outside** `public_html`, e.g. `/home/<account>/bittech`. Upload the zip there and choose *Extract*.
4. **Point the domain at `public/`:** under *Domains*, set the document root to `/home/<account>/bittech/public`.
   *If the host does not allow that:* extract the zip directly into `public_html` instead, then copy `deploy/cpanel-root.htaccess` to `public_html/.htaccess`. It sends every request into `public/`, so `.env` and the code can't be reached from the web.
5. **`.env`:** copy `.env.example` to `.env` in File Manager and edit it as in section 2 (production values, database names from step 2). Leave `APP_KEY` empty for now.
6. **Run the setup commands.** If the host has *Terminal*, run them there. Without one, use *Cron Jobs*: add a job set to every minute with the command below, wait about two minutes, check `storage/logs/setup.log`, then **delete the cron job**:

   ```
   cd /home/<account>/bittech && [ ! -f storage/setup.done ] && ( php artisan key:generate --force && php artisan migrate --force && php artisan db:seed --force && php artisan storage:link && php artisan optimize && touch storage/setup.done ) >> storage/logs/setup.log 2>&1
   ```

   (Use the full PHP path if needed, e.g. `/usr/local/bin/php` or `/opt/cpanel/ea-php82/root/usr/bin/php`. The host's docs list it.)
   The `storage/setup.done` marker makes it run only once. A second run would create a new app key, which logs everyone out and breaks two-step login, and would reset the services text. Still, remove the cron job once it has run.
7. **SSL:** under *SSL/TLS Status*, run AutoSSL for the domain.
8. **Hourly cron job:** add the permanent job described in [Scheduled jobs](#scheduled-jobs) (cPanel part).
9. Continue with section 3, *After the first install*.

> If `storage:link` fails because the host disables symlinks, ask support to create the link `public/storage → storage/app/public`. Without it, uploaded photos won't show.

### Updating on cPanel

1. Build a new zip on your PC.
2. Put the site in maintenance mode: run `php artisan down` in Terminal or as a one-time cron job.
3. Extract the new zip **over** the existing folder. Your `.env` and the uploaded photos in `storage/app/public` aren't in the zip, so they are kept.
4. Run `php artisan migrate --force && php artisan optimize && php artisan up` in Terminal, or as a one-time cron job (remove it afterwards).

## Demo on Wasmer

For showing the site to the client. In the Wasmer dashboard open the app → *Environment Variables*, set these and press *Save and redeploy*. Type only the value: no spaces or comments after it.

| Key | Value |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` (with `true`, every error shows source code to visitors) |
| `APP_URL` | `https://<app>.wasmer.app` |
| `LOG_LEVEL` | `warning` |
| `SESSION_SECURE_COOKIE` | `true` |

- Run `npm run build` before deploying and include `public/build` and `vendor`.
- **Photos uploaded in the admin** need a persistent volume mounted on the app's `storage/app/public` folder; without one they can disappear. The starting photos come with the code and always show.
- Scheduled jobs, real e-mail and SMS need the same setup as on any other host (sections 3 and 5).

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

Working e-mail is also needed for the admin **Forgot password** link.

### SMS to customers

Customers get a text when their request is received, confirmed or cancelled. E-mail goes out too when they gave an address. Out of the box, `SMS_DRIVER=log` only writes these texts to `storage/logs`, which is useful for checking the wording. `SMS_DRIVER=null` turns SMS off.

To send real texts, choose an SMS provider that delivers to Ethio Telecom and Safaricom Ethiopia numbers. Then:

1. Create `app/Support/Sms/<Provider>SmsGateway.php` implementing `App\Support\Sms\SmsGateway`. It is a single `send($to, $message)` method that calls the provider's HTTP API. Numbers arrive already formatted as `+2519…`.
2. Map it in `AppServiceProvider::register()` (there's a commented example line), e.g. `'provider' => new ProviderSmsGateway(...)`.
3. Set `SMS_DRIVER=provider`, `SMS_TOKEN` and `SMS_SENDER` (the sender ID the provider approved) in `.env`, then run `php artisan config:cache`.

A failed SMS is logged and never blocks a booking.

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
- [ ] The scheduler cron job is added (the dashboard checklist no longer shows *Scheduled jobs running*)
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
