# Architecture

Sodai is one Laravel application that serves two separate applications: a Blade
storefront for customers and an admin panel behind its own guard and permissions. There is
no API layer, no SPA and no second deployable — the split lives in the routes, the guards
and the service layer.

This page is the one-screen version of that. Each box names the directory or class that
owns it, so the next step is always a file open rather than a search.

```mermaid
flowchart TB
    visitor["Visitor or customer<br/>(browser)"]
    staff["Staff member<br/>(browser, /admin)"]

    subgraph http["HTTP layer — one Laravel application"]
        headers["SecurityHeaders<br/>CSP, HSTS, nosniff, referrer"]
        storefront["routes/visitor.php<br/>storefront + customer area"]
        adminRoutes["routes/admin.php<br/>/admin prefix"]
        customerAuth["CustomerAuthenticated<br/>verified, not banned or locked"]
        adminAuth["AdminAuthenticated<br/>+ PreventBackHistory"]
        demoGuard["DemoGuard<br/>public demo only"]
        permission["CheckAdminPermission<br/>per-route permission string"]
    end

    subgraph identity["Identity — two guards, two tables"]
        customerGuard["customer guard<br/>User model"]
        adminGuard["admin guard<br/>Admin model"]
        rbac["Spatie roles and permissions<br/>66 permissions, 5 roles"]
    end

    subgraph domain["Service layer — business logic"]
        visitorSvc["Services/Visitor<br/>Checkout, Cart, Catalog,<br/>Account, Reviews, Wishlist"]
        adminSvc["Services/Admin<br/>Order, Product, Coupon,<br/>Refund, Report, Settings"]
        sharedSvc["Services/Shared<br/>PricingService"]
    end

    subgraph data["Persistence"]
        db[("Database<br/>SQLite in dev, MySQL-ready")]
        cache[("Cache<br/>settings groups")]
        files[("storage/app/public<br/>product images, uploads")]
    end

    subgraph async["Background work"]
        scheduler["Scheduler<br/>schedule:run or schedule:work"]
        commands["Console commands<br/>reminders, reports,<br/>queue health, demo:reset"]
        queue[("Queue<br/>database driver, jobs table")]
        worker["queue:work<br/>Supervisor or composer dev"]
        mail["Mail<br/>SMTP, or log in demo mode"]
        logs[("Log channel")]
    end

    visitor --> headers
    staff --> headers
    headers --> storefront
    headers --> adminRoutes

    storefront --> customerAuth
    customerAuth --> customerGuard

    adminRoutes --> adminAuth
    adminAuth --> adminGuard
    adminAuth --> demoGuard
    demoGuard --> permission
    permission --> rbac

    storefront --> visitorSvc
    permission --> adminSvc
    visitorSvc --> sharedSvc
    adminSvc --> sharedSvc

    visitorSvc --> db
    adminSvc --> db
    visitorSvc --> cache
    adminSvc --> cache
    visitorSvc --> files
    adminSvc --> files

    visitorSvc --> queue
    scheduler --> commands
    commands --> db
    commands --> queue
    commands --> mail
    queue --> worker
    worker --> mail
    mail -. "DEMO_MODE: every mailer becomes log" .-> logs
    queue -. "DEMO_MODE: queue forced to sync" .-> worker
```

## Reading the diagram

**The front door.** Both applications are normal session-based Blade pages behind one
`web` middleware group. `SecurityHeaders` is appended globally in `bootstrap/app.php`, so
CSP, `nosniff`, `SAMEORIGIN` and the referrer/permissions policies apply to every response
(HSTS is added in production). There is no JSON API and no bearer-token surface.

**Two guards, two identity tables.** Customers authenticate through the `customer` guard
on `User`; staff through the `admin` guard on `Admin`. Both are session guards, but they
read different rows, so a customer session can never satisfy an admin route — and the
reverse. `config/auth.php` is the single place that names them.

**Admin requests pass four checks**, in this order:

1. `AdminAuthenticated` — signed in *on the admin guard*, and the account is still active,
   so a deactivated admin is logged out on the next request.
2. `PreventBackHistory` — no cached admin pages after sign-out.
3. `DemoGuard` — only active when `DEMO_MODE=true`; refuses deletes, settings, roles,
   admin accounts and CSV imports so one visitor cannot break the demo for the next.
4. `CheckAdminPermission` — the permission string on the route group, short-circuiting for
   `super-admin`. The Blade directives re-read the same names for row-action buttons, and
   `sidenav.blade.php` wraps every menu item in the permission its route enforces (groups
   use `@admincanany`, so a heading leaves with its last child), so a support agent sees six
   links instead of the full navigation. The menu is still a mirror of the routes, never the
   rule.

**Controllers are thin.** Anything with a rule in it — pricing, the checkout transaction,
stock locking, refund balances, CSV parsing — lives in `app/Services`. Visitor-facing and
admin-facing services are separate trees because the same noun behaves differently on each
side (`Services/Visitor/CartService` prices a cart for the person holding it;
`Services/Admin/CartService` lists abandoned carts for staff). `PricingService` is the one
shared piece, because shipping, tax and coupon maths must not diverge between checkout and
the admin order builder.

**Persistence** is a single relational database: SQLite by default (including in-memory
SQLite for tests), MySQL-ready by config. `Setting` caches its ten groups with
`Cache::rememberForever` and forgets a group on write, which is why settings reads are not
a query per page. Uploaded images and the seeded demo photos live in `storage/app/public`
behind the `/storage` symlink; the demo container mounts that directory, the database and
the logs on its volume.

**Background work is three pieces, not one.** Laravel's scheduler only *enqueues* work;
without a caller (`schedule:run` from cron, or `schedule:work`) the schedule is inert. And
queued mailables only send when a worker is running. So:

- the **scheduler** runs every minute and fires `carts:send-reminders`,
  `queue:monitor-depth`, `queue:alert-failed-jobs`, the weekly and monthly report emails,
  and the nightly `demo:reset`;
- each of those is a **console command** that checks its Settings toggle itself, which is
  why the schedule entries are unconditional;
- the **queue** holds customer mail (the guest order confirmation) in the `jobs` table
  until `queue:work` picks it up, so checkout never waits on the mailer. A dead worker
  does not break ordering — it silently stops the email, which is why the queue-health
  commands exist and why [`docs/queue-operations.md`](queue-operations.md) exists.

**Mail is a leaf, not a dependency.** Customer mail (order confirmation, password reset)
and admin mail (contact messages, cart reminders, sales summaries, queue alerts) go
through `app/Mail/Customer` and `app/Mail/Admin`. Checkout dispatches the confirmation
*after* the order transaction commits, so a mail failure can never roll back an order and
a rolled-back order is never emailed. In demo mode `DemoEnvironment::enforce()` replaces
every configured mailer with the `log` transport and forces the queue to `sync`, so a
public demo cannot deliver real email even if its `.env` is copied from a real shop.

## Where each boundary lives

| Boundary | File |
| --- | --- |
| Boot, route registration, middleware aliases | `bootstrap/app.php` |
| Guards, providers, password brokers | `config/auth.php` |
| Storefront routes | `routes/visitor.php` |
| Admin routes and permission groups | `routes/admin.php` |
| Email verification (the template demo pages were deleted; the storefront, `about` included, lives in `routes/visitor.php`) | `routes/web.php` |
| Schedule | `routes/console.php` |
| Business logic | `app/Services/{Visitor,Admin,Shared}` |
| Route middleware | `app/Http/Middleware` |
| Demo hardening and notice | `app/Support/DemoEnvironment.php`, `app/Http/Middleware/DemoGuard.php` |
| Mailables | `app/Mail/{Customer,Admin}` |
| Seeded demo catalog | `database/seeders/DemoCatalogSeeder.php` |
| Container boot, volume, scheduler start | `docker/entrypoint.sh` |

Related: [`docs/queue-operations.md`](queue-operations.md) for workers and alerts,
[`docs/demo-mode.md`](demo-mode.md) for the public-demo switch,
[`docs/deploy-demo.md`](deploy-demo.md) for the Railway deployment.
