# Glacial Studio

The website for Glacial Studio, a small web development studio: a single landing page (hero, about, services, products, past work and a contact form), a "Meet the Owner" page, and the privacy and terms pages.

Built with Laravel 13, Livewire 4 (single-file components in `resources/views/components` and `resources/views/pages`), Tailwind CSS 4 and Pest.

## Local setup

Requires PHP 8.4+, Composer and Node.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
composer run dev
```

`composer run dev` starts the web server, queue worker, log tail (Pail) and Vite together. The services, products and past work shown on the site are seeded by migrations.

## Tests

```bash
php artisan test --compact
vendor/bin/pint --format agent   # code style
npm run build                    # front-end build
```

Tests run on SQLite.

## Environment variables

Beyond the standard Laravel ones (`APP_*`, `DB_*`, `MAIL_*`):

| Variable | Purpose |
| --- | --- |
| `TURNSTYLE_SITE_KEY`, `TURNSTYLE_SECRET_KEY` | Cloudflare Turnstile keys for the contact form's security check. |
| `ADMIN_NOTIFY_EMAIL` | Where new contact messages are emailed. |
| `STATS_TOKEN` | Bearer token for the daily visit stats API (`GET /api/stats/daily`). |
| `VISITS_TOKEN_TTL`, `VISITS_RETENTION_DAYS` | Optional: visit beacon token lifetime (seconds, default 3600) and how long raw visit rows are kept (days, default 90). |

## Admin

Sign in at `/admin/login` with an admin's email and password. A one-time 6-digit code is then emailed to the admin (valid for 10 minutes), so mail must be set up. The contact inbox is at `/admin/messages`: filter, search, add notes and follow-up dates, and mark messages as replied.

The JSON API is `GET /api/messages` with `Authorization: Bearer <token>`, using an admin's API token. The old `/api/messages/{identifier}/{token}` URL still works for one release and sends a `Deprecation` header.

| Command | What it does |
| --- | --- |
| `php artisan make:admin {email}` | Create an admin user. |
| `php artisan admin:password {email}` | Set the admin's sign-in password. |
| `php artisan set:token {email} {token}` | Set the admin's API token (stored hashed). |
| `php artisan set:identifier {email} {identifier}` | Set the identifier for the deprecated API URL. |
| `php artisan unblock {ip}` | Remove an IP address from the banned list. |
| `php artisan visits:prune` | Delete visit rows past the retention period, keeping daily totals (scheduled daily). |
| `php artisan contact-messages:follow-ups` | Email `ADMIN_NOTIFY_EMAIL` the enquiries due a follow-up today, if any (scheduled daily at 08:00 UK time). |

The scheduler (`php artisan schedule:run` every minute, from cron) is needed for the daily prune.
