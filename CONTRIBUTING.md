# Contributing

Sodai is a solo portfolio project. The workflow below is the one the repository actually uses,
so a pull request that follows it can be reviewed and merged without a round trip.

## Before you start

- For anything bigger than a typo or a one-line fix, open an issue first — the
  [bug report](.github/ISSUE_TEMPLATE/bug_report.yml) or
  [feature request](.github/ISSUE_TEMPLATE/feature_request.yml) template. It avoids building
  something the backlog in [`.github/project-instructions.md`](.github/project-instructions.md)
  already rules out.
- **Security problems never go in an issue.** Read [SECURITY.md](SECURITY.md) and use private
  reporting.
- Setup questions: the README's [troubleshooting section](README.md#troubleshooting) first, then a
  `question`-labelled issue.

## Setup

1. Clone the repository and run `composer run setup` — it installs the Composer and npm
   dependencies, copies `.env.example` to `.env`, generates the app key, migrates SQLite and
   builds the assets.
2. Run `php artisan storage:link` — the seeded product photos are served from `/storage`.
3. Optional: `php artisan demo:seed` for the full demo catalog (8 products, 22 variants, 14
   orders, a refund, a coupon and the demo logins).
4. Run `composer run dev` — server, queue listener, log tail and Vite in one terminal.

The commands behind step 1, if you want to run them by hand: `composer install`,
`cp .env.example .env`, `php artisan key:generate`, `php artisan migrate`,
`npm install && npm run build`.

Requirements: PHP 8.3 or newer (the lockfile refuses 8.2), Composer 2, Node 22 — the versions CI
uses.

## The checks CI runs

Every pull request runs six jobs in `.github/workflows/laravel.yml`, and all of them have to be
green before a merge. Run the relevant ones locally before pushing:

| Job | What it runs | What it protects |
|---|---|---|
| Static checks | `vendor/bin/pint --test` | PSR-12 style |
| Tests (8.3) | `php artisan test --stop-on-failure` | the 528-test suite on SQLite |
| Assets | `npm ci && npm run build`, then a manifest check | the Vite bundles the Blade pages load |
| Browser tests | `npm run test:e2e` — Playwright with Chromium against a seeded SQLite database | real checkout, admin and auth flows |
| Advisory scan | `composer audit --locked` | fails on a known PHP advisory |
| Docker image | builds the demo image, boots it on a volume and walks the storefront | the deployable demo: `/up`, seeded catalog, `/storage`, Vite build inside the image, nightly reset |

Locally that is:

```bash
composer test              # php artisan test
vendor/bin/pint --test     # drop --test to fix
npm run build
npx playwright install chromium
npm run test:e2e           # needs a seeded database and the app running
composer audit --locked
```

The browser suite expects the environment the `browser` job sets (`APP_URL=http://127.0.0.1:8000`,
SQLite, `E2E_SEED=true`) because it seeds its own fixtures; copy those variables or run it
through the workflow's steps.

## Branches and pull requests

- Branch from `main`, the default branch. `develop` is not used — the workflow listens for it only
  in case one is ever created.
- Name branches `feature/short-description`, `bugfix/…`, `docs/…` or `chore/…`, matching the
  history.
- One logical change per commit, with an imperative subject (`Fix the set-password view name`) and
  a body that explains *why*. Do not mix a refactor into a fix.
- Open the pull request against `main`; the
  [pull request template](.github/PULL_REQUEST_TEMPLATE.md) asks for what changed, how it was
  checked and the issue it closes, and lists the six CI jobs it has to pass.
- Do not merge your own pull request; the maintainer merges once CI is green. Do not force-push a
  branch that is under review — push a follow-up commit instead.
- If `main` moves ahead, merge it into your branch. The workflow cancels superseded runs on the
  same branch, so a rebase does not leave stale checks blocking the PR.

## Coding standards

- PSR-12, formatted with Laravel Pint (`vendor/bin/pint`); CI enforces `--test`.
- Follow the existing shape: thin controllers, business rules in `app/Services/*`, validation in
  FormRequests, and access through route `permission:` middleware with the UI reading the same
  strings via `@admincan`. [docs/architecture.md](docs/architecture.md) is the map.
- Every behaviour change needs a Feature test in `tests/Feature`; a new admin module ships with
  permission, validation and business-rule coverage. Tests use `RefreshDatabase` on in-memory
  SQLite (see `phpunit.xml`).
- Anything touching authentication, permissions, uploads or rendered HTML needs a test in the same
  change — `tests/Feature/SecurityHardeningTest.php` and `AdminPermissionSweepTest.php` are the
  patterns to copy.
- Do not introduce dependency advisories: run `composer audit` after dependency changes, and never
  `npm audit fix --force` (it jumps majors — see the accepted advisories in
  [`.github/security.md`](.github/security.md)).
- Keep `.env`, `storage/` and `public/build` out of commits.

## Documentation

If a command, route, permission or count changes, the files that quote it change in the same pull
request: `README.md`, `docs/`, and `.github/project-instructions.md` for the backlog. The test
count in the README badge and the docs is checked by hand against a green CI run, so update it
when the suite grows.
