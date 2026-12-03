# Running Sodai as a public demo

Sodai is a portfolio project, so the intended public deployment is a demo: anyone can
browse, sign in with the seeded accounts, and place an order, and nobody receives real
email. This page covers the settings that make that safe and the one switch that enforces
it.

## The one switch

```dotenv
DEMO_MODE=true
```

`DEMO_MODE` is read by [`config/demo.php`](../config/demo.php) and applied at boot by
`App\Support\DemoEnvironment::enforce()`. When it is on:

- **every** configured mailer is replaced with the `log` transport, not just the default
  one, so `Mail::mailer('smtp')` cannot bypass it either;
- the queue connection is forced to `sync`, so queued mailables are handled in the request
  or command instead of waiting for a worker;
- a warning is written to the log if the configured mailer was not already `log`, so an
  operator notices a copied `.env`.

The point is that the demo does not depend on `MAIL_MAILER`, `QUEUE_CONNECTION` or the
`.env` being right. Registration, email verification, password reset, contact messages,
guest checkout confirmations and cart reminders all keep working — the messages are
written to the log instead of being delivered.

## Recommended demo `.env`

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://demo.example.com

DEMO_MODE=true
MAIL_MAILER=log
QUEUE_CONNECTION=sync

# A database of its own. Never the database a real shop uses.
DB_CONNECTION=sqlite
DB_DATABASE=/home/you/demo/database/demo.sqlite

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true

# The seeded demo accounts get this password instead of the built-in one.
SEED_DEMO_PASSWORD=change-me-before-publishing

# Printed on the notice bar so visitors can sign in without the README.
DEMO_CREDENTIALS_PASSWORD=change-me-before-publishing

# Optional: the bar's wording, and the admin-write ceiling per IP per minute.
DEMO_NOTICE="Demo data — reset regularly."
DEMO_WRITE_LIMIT=30
```

`APP_ENV=production` is deliberate: it turns off debug pages and enables HSTS from
`SecurityHeaders`, while `DEMO_MODE` keeps email off.

## Throwaway database

The demo database is disposable by design. Build it once:

```bash
touch database/demo.sqlite
php artisan migrate --force
php artisan storage:link
php artisan demo:seed --force
```

`--force` skips the "seed into this database?" confirmation, which a deploy script cannot
answer. Run it without the flag when you are at a terminal and want to see the database
path first. If the seeder skips itself — production without `SEED_DEMO_PASSWORD`, for
instance — `demo:seed` exits non-zero, so a deploy fails instead of publishing an empty
catalog.

`php artisan storage:link` is not optional: the seeded product photographs are copied into
`storage/app/public` and served through `/storage`, so without the symlink every catalog and
order image 404s. If the link is already in place the command answers "link already exists"
and changes nothing; that is fine.

`demo:seed` and its undo `demo:clear` refuse to run under `APP_ENV=production` unless
`DEMO_MODE=true`, which is why the demo `.env` above sets it. Seeding also requires
`SEED_DEMO_PASSWORD` outside `local`/`development`/`testing`, because the built-in demo
password would otherwise be a live super-admin account.

## Nightly reset

Visitors change the demo on purpose — they rename products, empty stock, cancel orders,
delete the demo customer. `demo:reset` undoes that in one step:

```bash
php artisan demo:reset --force    # clear, reseed, then check the result
php artisan demo:reset --dry-run  # what would be replaced, without touching anything
```

It runs `demo:clear` and `demo:seed` in the only order that works, then counts the seeded
products, orders and customers and looks for the demo admin. A reset that cleared the
volume but failed to reseed exits non-zero, so a broken night is not mistaken for a fresh
demo. Like the two commands it wraps, it does nothing unless `DEMO_MODE=true`.

`routes/console.php` schedules it daily at 03:00 app time — the `timezone` in `config/app.php`,
`Asia/Dhaka` for this app — with a 30-minute overlap lock. Laravel's scheduler still needs a caller every minute —
`docker/entrypoint.sh` starts `php artisan schedule:work` for the demo container, and any
other host can use cron:

```
* * * * * cd /path/to/sodai && php artisan schedule:run >> /dev/null 2>&1
```

`php artisan schedule:list` shows the `demo:reset` entry. The morning after, the run leaves
its own line in the log — `Demo reset complete: 8 products, 14 orders, 6 customers, and the
demo admin account.` With the demo's `LOG_CHANNEL=stderr` that line is in the platform log
rather than on disk.

Visitor-created rows survive a reset: accounts a visitor registers, the orders they place
and their contact messages are left as they are. Only the rows the seeder owns are rebuilt.
A reset also takes about a second, during which the storefront can briefly look empty.

Never point `DB_DATABASE` at an existing shop's database, and never run `demo:seed` against
one.

## Safety for a public demo

Sharing a URL means strangers will poke the admin panel. Three things keep that harmless.

**The notice.** Every storefront and admin page carries a bar that says the data is a demo
and prints the seeded accounts. It reads `DEMO_NOTICE` and the three `DEMO_*` credential
variables above; the password is only printed when `DEMO_CREDENTIALS_PASSWORD` is set, so a
deployment that has not published one shows the accounts but no password.

**The write guard.** `App\Http\Middleware\DemoGuard` runs on the authenticated admin routes
while `DEMO_MODE` is on. It refuses:

| Refused | Why |
| --- | --- |
| every `DELETE` (products, orders, customers, brands, coupons, banners, roles, admins, images, 2FA) | one visitor should not empty the catalog for the next one |
| settings screens (`admin.settings.*`) | the demo's company, tax, invoice and payment copy is what visitors came to look at |
| roles and permissions (`admin.users.roles.*`) | a wrong role can lock everyone out of the demo |
| admin accounts and the shared profile (`admin.users.store`, `update`, `toggle-status`, `profile.update`, `profile.password`) | changing the demo password locks everyone else out |
| two-factor enable/disable | same: the next visitor could not sign in |
| CMS page edits and CSV import | open text and bulk writes are the two ways a demo turns into a spam host |
| failed-job retries | no visitor needs to replay the demo's queue |

Ordinary work still works, and is the part worth demonstrating: editing products and
variants, moving an order through its statuses, cancelling one, approving reviews, creating
coupons, placing a storefront order. Blocked requests redirect back with an error message
(or answer `403` to JSON requests); the write never reaches a controller.

**The write ceiling.** Signed-in writes are capped per IP per minute by `DEMO_WRITE_LIMIT`
(30 by default). Over the cap the request is refused with the same error message (`429` for
JSON). The public storefront routes have their own limits already: contact 5/min, checkout
20/min, cart 60/min, sign-in and password resets 10/min, reviews 10/min, all defined with
`throttle:` in `routes/visitor.php`.

All of this is off unless `DEMO_MODE=true`; a normal deployment keeps its usual permissions.
`tests/Feature/DemoSafetyTest.php` pins the notice, the credentials fallback, the refused
delete and settings write, the allowed edit, and the per-IP cap.

## Demo credentials

| Account | Email | Password |
| --- | --- | --- |
| Super admin | `demo-admin@example.com` | value of `SEED_DEMO_PASSWORD` (or `Demo#12345` locally) |
| Customer | `demo-customer@example.com` | same |

The demo seeder gives the admin the `super-admin` role — the write guard above, not a
permission, is what stops a visitor destroying the demo. Do not treat the demo database as
containing anything private, and do not carry real customer rows into it.

## No real payment provider

Sodai takes **Cash On Delivery** only. There is no gateway package in `composer.json` and
no payment credentials in `.env.example`, `config/services.php` or the codebase, so a demo
checkout cannot charge anyone. Adding a gateway is on the roadmap; whoever does it will
have to gate it behind demo mode the same way mail is gated.

The only third-party request the app can make is reCAPTCHA verification, which uses
`RECAPTCHA_SITE_KEY`/`RECAPTCHA_SECRET_KEY`. A local checkout with `APP_DEBUG=true` skips
the check, but this demo runs with `APP_ENV=production`, so set both keys: without them the
sign-in, registration, password-reset and contact forms reject a missing token.

## Checking a deployment

Email in a demo should only ever appear in the log. The filename follows the log channel —
`laravel.log` for `single`, `laravel-YYYY-MM-DD.log` for `daily` — so use the glob. After a
guest checkout, confirm the confirmation message is there and that nothing is queued:

```bash
grep -i "order confirmation" storage/logs/laravel*.log
php artisan queue:failed          # a demo with DEMO_MODE=true never queues mail
```

The message is logged as the full MIME body, which is why the view's "Order Confirmation"
title is what matches; the subject line reads `Order #ORD-… confirmed - Sodai`.

`tests/Feature/DemoModeTest.php` pins the behaviour: with demo mode on, both the default
mailer and a named `smtp` mailer resolve to Laravel's `LogTransport`, and the queue
connection becomes `sync`.
