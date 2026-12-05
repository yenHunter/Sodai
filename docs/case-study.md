# Building Sodai: an e-commerce platform where the boring parts are the interesting ones

Most Laravel e-commerce repositories are CRUD demos with a nice theme. They show you a
product list, a cart and an admin table, and they stop exactly where the real questions
start: what happens when two people buy the last unit, how do you model a mug that comes
in three colours and two sizes with different stock in each combination, and how do you
give a support agent permission to change an order status without giving them the settings
page?

Sodai is my attempt at answering those questions in one place. It is an open-source
single-vendor shop: a Blade storefront for customers and a separate admin panel behind its
own authentication guard, roles and 66 granular permissions, built on Laravel 13 and PHP
8.3. It is a portfolio project, not a product — payment is Cash On Delivery only and the
demo data is synthetic — but the interesting parts are real, and they are the parts this
post is about.

![The Sodai storefront homepage, rendered from the seeded demo catalog](https://raw.githubusercontent.com/yenHunter/Sodai/main/docs/screenshots/storefront-home.png)

**Repository:** [github.com/yenHunter/Sodai](https://github.com/yenHunter/Sodai) ·
**Demo:** runs locally in two commands (see [the end of this post](#try-it)) ·
**Screenshots and a 32-second GIF:** in the [README](https://github.com/yenHunter/Sodai#screenshots)

## The problem I actually set out to solve

I had two goals, and only one of them was "build a shop".

The first was to practise the decisions that a tutorial hides behind a `php artisan
make:model -mcr`. Inventory that can run out between "add to cart" and "place order".
Guest checkout that has to create an account without ever emailing a stranger's address by
accident. An admin panel where the buttons and the routes agree about who may do what. A test
suite that fails when a business rule breaks, not when a page returns a 500.

The second was to have something concrete to point at when discussing those decisions,
because "I understand transactions" is a claim and `CheckoutService::placeOrder` is
evidence.

So the scope is deliberately small in features and deliberately deep in rules: one vendor,
one currency, one payment method, a two-level category tree. Everything else is treated as
if the shop were real.

## Architecture: one application, two applications

There is no API layer, no SPA and no second deployable. Sodai is a single Laravel
application that serves two applications, and the split lives in routes, guards and the
service layer rather than in separate codebases.

```
Browser ──▶ SecurityHeaders ──┬─▶ routes/visitor.php ──▶ customer guard (User)
                              │        └─▶ Services/Visitor ─┐
                              │                              ├─▶ Services/Shared (PricingService)
                              └─▶ routes/admin.php ──────────┘        │
                                       ├─▶ AdminAuthenticated          ▼
                                       ├─▶ PreventBackHistory      database, cache,
                                       ├─▶ DemoGuard               storage, queue
                                       └─▶ CheckAdminPermission ──▶ Spatie RBAC
```

The full diagram — including the scheduler, queue worker and mail — is in
[`docs/architecture.md`](https://github.com/yenHunter/Sodai/blob/main/docs/architecture.md).
Three things in it are worth calling out because they are where most of the design effort
went:

**Two guards, two tables.** Customers authenticate through the `customer` guard on `User`;
staff through the `admin` guard on `Admin`. Password resets are split the same way, with
separate token tables and different expiry windows (60 minutes for customers, 30 for
admins). Middleware re-checks account state on every request, so a deactivated admin is
logged out by their next click rather than at token expiry.

**Middleware order is a security decision.** Admin requests pass `AdminAuthenticated`, then
`PreventBackHistory`, then `DemoGuard`, then the per-group `CheckAdminPermission`. Putting
the demo guard before the permission check means a refused write is refused for the same
reason regardless of which role the visitor holds — the message does not leak whether a
permission exists.

**Controllers are thin on purpose.** Pricing, the checkout transaction, stock locking,
refund balances and CSV parsing live in `app/Services`, split into `Visitor`, `Admin` and
`Shared` trees. `PricingService` is the only shared piece, because shipping, tax and coupon
maths must not diverge between the storefront checkout and the admin's POS-style order
builder. The order-item snapshot field list exists exactly once, in
`PricingService::buildOrderItemPayload`, so the two callers cannot drift.

## The tradeoffs I would defend in a review

### 1. A five-table variant graph instead of columns

A mug page lets you pick a colour and a size, and each combination has its own SKU, price,
stock and image. Flat columns (`color`, `size`, `stock`) cannot express "Sage / 350 ml has
26 units and Sage / 450 ml has 18" without one product row per combination — which would
duplicate the description, photos and SEO fields six times and make editing the product a
data-entry nightmare.

So the catalog is a graph: `product_options` (`Color`, `Size`, `Weight`, or a custom
option) own `product_option_values`; each `product_variants` row joins its values through
`product_variant_option_values`. The product row caches `min_price`, `max_price` and
`total_stock`, recomputed on every stock change by `Product::refreshPriceAndStockCache`.

What it costs: five tables to keep consistent, a cache that has to be invalidated on every
stock path, a more involved admin form (the variant matrix is generated from the selected
options), and a CSV importer that matches variants by SKU instead of by row number. What it
buys: one product to edit, one URL to share, and correct per-combination inventory.

Order lines snapshot what was sold — product name, SKU, image and a rendered
`variant_options` string such as `Color: Clay, Size: 350 ml` — and
`order_items.product_variant_id` is `nullOnDelete`. Editing or retiring a variant never
rewrites history; an order placed last year still renders correctly after the catalog
moves on.

### 2. Two identity tables instead of `users.is_admin`

One `users` table with a boolean flag is less code. I chose two tables because the failure
modes are asymmetric: with one table, a single missing `where('is_admin', false)` in a
storefront query can hand a customer an admin session, and a stolen customer cookie is one
bug away from staff access.

Two tables mean two providers, two session realms, two password brokers and a small amount
of duplicated middleware. That is the price, and it is paid once. A customer session can
never satisfy an admin route because there is no row it could match.

### 3. `lockForUpdate()` in a project that ships SQLite

Checkout runs inside `DB::transaction`. Each cart line re-reads its variant with
`lockForUpdate()`, then re-checks `is_active` and `stock_quantity` against that locked row
instead of trusting the cart; the coupon is locked and re-validated; the order number is
allocated under a lock; stock is decremented, caches refreshed, the status history written
and the cart cleared — all before commit. If any step throws, the whole order disappears.

I want to be precise about the guarantee, because it is a good example of knowing what your
database actually does: on SQLite, `lockForUpdate` compiles to an empty string. The row
lock protects nothing there; SQLite serialises writers at the database level instead. The
lock is written for MySQL, which is the deployment target the config supports. This is
tested for logical correctness (stock exhaustion discovered after add-to-cart, a variant
deactivated mid-session, coupon limits) but not stress-tested under real concurrent load —
an honest gap, and one of the first things I would add before claiming production
readiness.

### 4. Mail queued after the commit, never inside it

`CheckoutService` dispatches the guest confirmation *after* the transaction closes, and
catches the failure to log it. A mail outage therefore cannot roll back an order, and a
rolled-back order is never emailed. The tradeoff is that mail is at-least-once and
asynchronous: without a running queue worker, ordering works and email silently stops.

That last part is easy to underestimate. It is why the project ships queue-depth and
failed-job monitoring commands, a supervisor config, and
[`docs/queue-operations.md`](https://github.com/yenHunter/Sodai/blob/main/docs/queue-operations.md).
A dead worker is indistinguishable from a working shop until someone notices the silence.

### 5. One permission per action, not per screen

66 permissions across 20 groups is a lot for a project this size, and I would argue about
it with myself. The alternative — five role checks like `canManageOrders` — is less code
and less ceremony.

The reason for granularity is the UI: `routes/admin.php` and the individual buttons read the
same permission strings, so a support user who may update an order's status but not delete it
sees exactly those controls. Coarse flags put that decision in a Blade template, where it
drifts.

## Security decisions, and one I would change

**Rich text is sanitised on the way in, with a whitelist.** CMS pages and product
descriptions are rendered with `{!! !!}`, so `HtmlSanitizer` parses the HTML and keeps only
a known tag list and attribute list. Unknown tags and anything starting with `on` are
dropped; `href` and `src` are limited to `http`, `https`, `mailto` and `tel` after
*double* URL-decoding, so `javascript%3A` and its encoded cousins are caught; `data:` is
accepted only for images. Uploaded SVGs get their own pass, because an SVG opened directly
is a document that can execute.

**Every customer resource is checked for ownership, not just authentication.** A trait
compares `user_id` on the model with the customer guard's id and answers 403. It is used by
the order, review, address, cart and wishlist controllers — the places where "signed in"
and "allowed" are not the same thing.

**Throttling is applied where a request costs something.** Contact form 5/minute (every
submission sends mail), checkout and coupon preview 20/minute, cart mutations 60/minute,
all auth surfaces 10/minute, admin 2FA and login 5/minute. The limits live on the routes,
visible next to the thing they protect.

**The demo hardening is code, not documentation.** A public demo that copies a real `.env`
would send real email, so `DemoEnvironment::enforce()` replaces *every* configured mailer
with the `log` transport and forces the queue to `sync` when `DEMO_MODE` is on — including
mailers requested by name, which is the bypass a single `mail.default` change would miss. A
second layer, `DemoGuard`, refuses deletes and the writes that reshape the demo (settings,
roles, the shared account, CSV import) by route name, and caps admin writes per IP per
minute. Editing products and moving an order through its statuses still works, because
that is the part a visitor came to see. `demo:reset` rebuilds the catalog nightly and exits
non-zero if it cleared the volume without reseeding.

**What I would change: the Content-Security-Policy still allows `'unsafe-inline'` for
scripts.** The bundled themes use inline handlers and inline initialisation, so tightening
it to a nonce would mean touching template files I do not want to fork. I know what it
costs: `'unsafe-inline'` removes most of the XSS value CSP would otherwise provide, and the
sanitizer is doing that work alone. It is on the list, not done.

## Test strategy: pin rules, not pages

The suite is **501 tests and 2,105 assertions**, running in about 33 seconds against
in-memory SQLite. It is behavioural rather than smoke-level:

- `VisitorCheckoutTest` covers stock exhaustion found *after* add-to-cart, a variant
  deactivated mid-session, coupon minimums, per-user usage limits, expired coupons, full
  cart clearing, and the guest confirmation actually being delivered by a real queue worker.
- `SecurityHardeningTest` covers the sanitizer, a variant-matrix JSON payload that tries to
  break out of its `<script>` tag, a `javascript:` CTA URL, and an SVG logo stored without
  active content.
- `DemoSafetyTest` pins the notice, the credential fallback, the refused delete, the allowed
  edit and the per-IP cap — including that all of it disappears with demo mode off.
- `DemoResetCommandTest` renames a product, reprices a variant, empties its stock and deletes
  an order, then asserts the nightly reset puts the catalog back.

Two things I learned from writing them:

**A test suite is how you find out a documented setup is broken.** While re-running the
README from a clean clone, sign-in failed on every auth form: the validation rules said
`g-recaptcha-response` was `required` while `ReCaptcha::validate()` skipped Google in local
debug. Both behaviours were individually reasonable; together they made the documented demo
login impossible. The fix was one method, `ReCaptcha::isSkipped()`, used by all eight
request classes so the token is required exactly where it is checked. No unit test would
have caught it — walking the documented path did.

**CI is part of the test strategy.** Every pull request runs six jobs: Pint, the asset
build, PHP 8.3 with the suite, a Playwright browser flow, a blocking `composer audit`, and a
Docker image build that boots the container and checks it serves. That last one caught a
healthy-looking shell script that only failed on a cold volume.

What the tests do **not** cover: concurrent load (see the SQLite note above), a payment
gateway (there is none), email deliverability (the demo logs mail by design), or visual
regression.

## Honest limitations

- **No live demo URL yet.** The deployment (Dockerfile, Apache config, entrypoint, Railway
  manifest) is written and verified locally against a production-mode SQLite volume, but it
  has not been published. The [README](https://github.com/yenHunter/Sodai#quick-start)
  brings the same catalog up locally in two commands.
- **The repo is not fully open source.** Sodai's own code is MIT, but the bundled **UBold**
  admin theme and **Ekka** storefront theme are paid ThemeForest templates. They are
  committed so the app can be run and reviewed, and excluded from the MIT grant —
  see [`THIRD-PARTY-NOTICES.md`](https://github.com/yenHunter/Sodai/blob/main/THIRD-PARTY-NOTICES.md).
  Anything approaching a
  production deployment needs those replaced.
- **Cash On Delivery only.** Checkout is complete, but the payment step is deliberately out
  of scope for a portfolio project with synthetic data.
- **The sidebar gate is a mirror, not a rule.** Menu items read the same permission strings
  as their routes (`@admincan`/`@admincanany`, with a heading hidden once nothing is left
  under it), and `AdminSidebarTest` renders the menu for a support account and then asserts
  every hidden link really answers 403. It is still a second list: add a route without
  wrapping its menu item and the drift is silent until someone adds that case to the test.

## What I would do differently

1. **Build the demo mode on day two, not week two.** Everything else got easier once a
   throwaway database, seeded catalog and safe mail transport existed: screenshots,
   the GIF, the reset job, and testing by hand.
2. **Write the onboarding doc before the features.** Half the bugs I fixed in the last
   stretch were documented-setup bugs, not code bugs, and they only surfaced by following
   the README literally in an empty directory.
3. **Start with the nonce-based CSP.** Retrofitting it into a bundled theme is the kind of
   work that never gets prioritised.

## Try it

```bash
git clone https://github.com/yenHunter/Sodai.git
cd Sodai
composer run setup
php artisan storage:link
php artisan demo:seed
composer run dev
```

Sign in as `demo-admin@example.com` / `Demo#12345` (super admin) or
`demo-customer@example.com` / `Demo#12345`. The demo catalog is 8 products, 22 variants,
4 categories, 6 customers and 14 orders across every status, with a coupon, a refund and a
pending review to moderate.

![Choosing a variant, checking out, and finding the order in the admin panel](https://raw.githubusercontent.com/yenHunter/Sodai/main/docs/screenshots/demo.gif)

- **Code:** [github.com/yenHunter/Sodai](https://github.com/yenHunter/Sodai)
- **Architecture diagram:** [`docs/architecture.md`](https://github.com/yenHunter/Sodai/blob/main/docs/architecture.md)
- **Public demo notes:** [`docs/demo-mode.md`](https://github.com/yenHunter/Sodai/blob/main/docs/demo-mode.md)
  and [`docs/deploy-demo.md`](https://github.com/yenHunter/Sodai/blob/main/docs/deploy-demo.md)

If any of the tradeoffs above are ones you would have made differently, I would like to
hear it — that is the part of building in public that is actually useful.

## About the author

I'm **Firoz Ebna Jobaier**, a PHP and Laravel developer. Sodai is the project I point at
when I want to talk about service layers, database transactions and permission checks
instead of adjectives — and building it taught me more about the unglamorous half of a shop
than any tutorial did.

- **Repository:** [github.com/yenHunter/Sodai](https://github.com/yenHunter/Sodai)
- **GitHub:** [@yenHunter](https://github.com/yenHunter)
- **LinkedIn:** [firoz-ebna-jobaier](https://www.linkedin.com/in/firoz-ebna-jobaier)
