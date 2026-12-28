# End-to-end tests

Playwright smoke and authentication tests for the storefront and admin panel.

## Local run

Use a throwaway SQLite database so the development database is untouched. The
`E2E_SEED` flag adds the deterministic MFA admin used by `admin-auth.spec.js`;
it is never seeded in production.

```bash
E2E_SEED=true DB_CONNECTION=sqlite DB_DATABASE=database/e2e.sqlite \
  php artisan migrate:fresh --seed --force

E2E_SEED=true DB_CONNECTION=sqlite DB_DATABASE=database/e2e.sqlite \
  npm run test:e2e
```

On Windows Git Bash the same multi-line `VAR=value command` syntax works. The
config starts `php artisan serve` on `127.0.0.1:8000` automatically, or reuses
an existing server on that port.

- `npm run test:e2e` — headless run.
- `npm run test:e2e:ui` — Playwright UI mode.

## Seeded accounts

| Account | Email | Password |
|---|---|---|
| MFA-enabled admin | `e2e-admin@example.com` | `E2ePassword#123` |
| Regular demo admin | `admin@cyberjatra.com` | `Admin#123` |

The MFA admin's TOTP secret and recovery codes are fixed in
`database/seeders/E2eSeeder.php`; `tests/e2e/support/totp.js` derives current
codes from that secret. **These are test-only credentials** — the seeder
requires `E2E_SEED=true` and refuses to run in production.

The same seeder creates the checkout fixtures used by `checkout.spec.js`:

| Fixture | Value |
|---|---|
| Product | `/products/e2e-checkout-product` (৳100, 50 in stock) |
| Coupon | `E2ECHECKOUT` (10% off) |
| Guest checkout | enabled via the `order.allow_guest_checkout` setting |
| Accessory product | `E2E Accessory Product` in category `E2E Accessories` (used by `admin-products-export.spec.js`) |
| Status fixtures | `E2E Inactive Product` (inactive, 5 in stock) and `E2E Out Of Stock Product` (active, 0 in stock) in category `E2E Status` (used by `admin-products-export.spec.js`) |
| Delivered order | `E2E-ORD-DELIVERED` (used by `admin-orders-export.spec.js`) |
| Pending order | `E2E-ORD-PENDING` (used by `admin-orders-export.spec.js`) |
| Archived order | `E2E-ORD-ARCHIVED` (dated 30 days ago, outside the export spec's date window) |
| Dashboard preview | `admin-dashboard.spec.js` logs in as the demo admin; the delivered and pending orders, `E2E Checkout Product` and `E2E Out Of Stock Product` fill the cards, lists and revenue chart |

## CI

The `e2e` job in `.github/workflows/laravel.yml` starts from a fresh SQLite
database with `E2E_SEED=true`, builds assets, installs Chromium, runs the suite
and uploads `playwright-report/` plus `test-results/`.
