# Deploying the public demo

The demo runs as one container: PHP 8.3 + Apache serving the Laravel app, with SQLite,
the seeded photos and uploads on a persistent volume. There is no queue worker —
demo mode forces `QUEUE_CONNECTION=sync` — and no mail provider, because demo mode
replaces every mailer with the log transport (see [`demo-mode.md`](demo-mode.md)).

The repository ships everything the host needs:

| File | Purpose |
|---|---|
| `Dockerfile` | Builds Vite assets and Composer vendors, then a PHP 8.3 + Apache runtime |
| `docker/entrypoint.sh` | Rewrites Apache to `$PORT`, links storage to the volume, migrates, seeds once |
| `docker/apache-demo.conf` | Serves `public/` with a front-controller fallback |
| `railway.json` | Dockerfile builder, `/up` health check, restart on failure |
| `.github/workflows/laravel.yml` | On every pull request, builds this image, boots it on a scratch `/data` volume and asserts `/up`, the storefront, a built asset and a demo photo respond |

## 1. Create the service

1. On [Railway](https://railway.com), **New Project → Deploy from GitHub repo**, pick
   `yenHunter/Sodai`. Deploy `main` once PR #47 (`feature/week3-content`) is merged;
   until then point the service at that branch. `main` still runs `laravel/framework`
   v13.43.0 — inside the CVE-2026-142610 range — and lacks the variant-count fix and its
   migration (audited 2026-12-04). `railway.json` selects the Dockerfile, so no build
   command needs configuring.
2. Add a **volume** to the service and mount it at **`/data`**. One gigabyte is plenty.
   Without it, every redeploy starts from an empty database and re-seeds.

## 2. Set the variables

In **Variables**, add these. `APP_KEY` must exist before the first boot or the container
refuses to start with a readable message.

| Variable | Value |
|---|---|
| `APP_KEY` | `php artisan key:generate --show` (prints `base64:…`; do not commit it) |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://<the domain you generate in step 3>` |
| `DEMO_MODE` | `true` |
| `SEED_DEMO_PASSWORD` | a long random string; this is the demo account password |
| `DEMO_CREDENTIALS_PASSWORD` | the same value; this is what the notice bar prints so visitors can sign in |
| `DB_CONNECTION` | `sqlite` |
| `DB_DATABASE` | `/data/demo.sqlite` |
| `LOG_CHANNEL` | `stderr` |
| `LOG_LEVEL` | `debug` — the log mail transport writes at debug level, and the demo relies on it |
| `SESSION_DRIVER` | `database` |
| `CACHE_STORE` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |

`QUEUE_CONNECTION` and `MAIL_MAILER` do not need setting: demo mode forces both.

Add `RECAPTCHA_SITE_KEY` and `RECAPTCHA_SECRET_KEY` too. `APP_ENV=production` does not skip
the reCAPTCHA check, so without a v3 key pair for the domain in step 3 the sign-in,
registration, password-reset and contact forms reject every submission (see the
[troubleshooting table](../README.md#troubleshooting)). A v3 key pair is bound to domains,
so generate the domain in step 3 first (or add it to the key afterwards), then set both
variables and redeploy.

## 3. Generate the domain, then fix `APP_URL`

**Settings → Networking → Generate Domain**, copy the URL into `APP_URL`, and let the
service redeploy. Laravel builds asset and link URLs from `APP_URL`; leaving it at
`localhost` gives you a working page with broken CSS.

## 4. What the first boot does

`docker/entrypoint.sh` runs as root, then hands over to Apache:

1. Refuses to start unless `APP_KEY` and `DEMO_MODE=true` are set.
2. Creates `/data/demo.sqlite` if the volume is new, and `/data/storage/{app/public,framework,logs}`.
3. Points `storage/app/public`, `storage/framework` and `storage/logs` at the volume,
   then `storage:link` so photos are served from `/storage/...`.
4. `config:cache` and `view:cache` (routes are left uncached: `routes/web.php` still
   holds closure routes).
5. `migrate --force`, then seeds the demo catalog **only** when the volume's `products`
   table is empty. Later deploys leave visitor changes alone; the nightly reset is what
   undoes them (step 6).
6. Starts `php artisan schedule:work` as `www-data` — the nightly `demo:reset` — then Apache
   on `$PORT`.

Emails — order confirmations, password resets — are written to the deployment log, not
sent. In Railway open **Deployments → View Logs** and look for `Order Confirmation`.

## 5. Verify the demo

Sign in with the demo accounts (password = `SEED_DEMO_PASSWORD`):

| Role | Email |
|---|---|
| Super admin | `demo-admin@example.com` |
| Customer | `demo-customer@example.com` |

Then walk the same list the plan uses to call the day done:

- [ ] The storefront homepage lists banners and products with photos.
- [ ] A product page shows its variant matrix; adding a variant to the cart works.
- [ ] Guest checkout completes and the order confirmation appears in the logs.
- [ ] The customer can sign in and see the order in their account.
- [ ] `/admin` accepts the demo admin and the orders list shows 14 demo orders.
- [ ] Opening an order and moving its status works.

`/up` answers with an empty 200 whenever the container is considered healthy; that is
what Railway's health check polls.

## 6. Resetting the demo

The container's scheduler resets the demo every night at 03:00 Dhaka time (the `timezone`
in `config/app.php`), so a visitor who
renamed a product or emptied its stock is undone without anyone watching. The demo accounts
come back with the password from `SEED_DEMO_PASSWORD`.

Reset by hand from the Railway shell when you do not want to wait for 03:00:

```bash
php artisan demo:reset --force    # demo:clear, then demo:seed, then a completeness check
php artisan demo:reset --dry-run  # what would be replaced
```

The reset and the two commands it wraps refuse anything but `DEMO_MODE` deployments, and
`demo:clear` never deletes a real record or a setting a shop has changed. A reset takes
about a second; the storefront can look empty while it runs. To start from a clean database
instead, delete `/data/demo.sqlite` and redeploy; the volume is re-seeded on boot.

## 7. Updating an existing deployment

`docker/entrypoint.sh` seeds only when the volume's `products` table is empty, so a permission
added after the first boot never reaches a deployed volume on its own. After a deploy that
adds one, run the seeder once from the Railway service shell:

```bash
php artisan db:seed --class=RolePermissionSeeder --force
```

`demo:reset` already does this — `DemoCatalogSeeder` calls `RolePermissionSeeder` — so the
nightly reset, or a manual `php artisan demo:reset --force`, repairs it too. Until one of them
runs, the sidebar hides the Jobs and Log entries even for the demo super admin: the menu asks
`@admincan('system.view')`, and only the route middleware short-circuits for the `super-admin`
role. Every template demo page is gone in the same release — `/apps`, `/ui`, `/layouts`,
`/tables`, `/form`, `/charts`, `/icons`, `/pages`, `/plugins`, `/maps`, `/error`, `/auth`,
`/auth-split`, `/widgets`, `/configuration`, `/index`, `/landing` and `/dashboard/projects` —
and those URLs return 404.

## Pre-flight audit (2026-12-04)

Repository-side checks; the account-side steps below are still required.

| Check | Result |
|---|---|
| `main` contains `Dockerfile`, `railway.json`, `docker/entrypoint.sh` and `config/demo.php` | Yes — identical to `feature/week3-content` |
| `main` is safe to deploy today | **No.** It runs `laravel/framework` v13.43.0 (CVE-2026-142610 range) and lacks the variant-count fix and migration. Deploy the PR #47 branch, or merge it first |
| Image builds, boots on a scratch `/data` volume and serves `/up`, the storefront, a product page, the cart, `/admin/login`, the built CSS and JS, and a demo photo | CI `Docker image` job, green on 2026-12-04 |
| A second boot reuses the volume without reseeding | Asserted by the same CI job |
| The scheduler starts and `demo:reset` is registered inside the image | Asserted by the same CI job |
| `DEMO_MODE` forces the log mailer and the sync queue | `tests/Feature/DemoModeTest.php` |
| Local Docker or Railway CLI available for a dry run | Neither is installed on the audit machine; the build is verified only in CI |

Still needed before a directory submission can use the URL: the owner's Railway account,
a `/data` volume, the variables above (including `DEMO_CREDENTIALS_PASSWORD`), a generated
domain copied into `APP_URL`, a reCAPTCHA v3 key pair for that domain, and the verification
walk in step 5. Then put the URL in `README.md` and in
[`directory-submissions.md`](directory-submissions.md).

## Limitations

- **Single instance.** SQLite and the local volume assume one container; do not scale to
  several replicas.
- **The scheduler is not supervised.** `schedule:work` runs beside Apache; if it dies the
  site keeps serving but the nightly reset stops. Reboot the service if the log stops
  showing the 03:00 reset.
- **Sessions and cache in SQLite.** Fine for a demo; a real deployment should use MySQL
  and Redis.
- **No queue worker.** Everything runs synchronously, deliberately.
- **The demo admin can edit catalog data.** Plan day 10 adds a visible notice and
  restricts destructive actions.
