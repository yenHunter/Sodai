# Contributing Guide

## Setup Instructions
1. Clone the repository
2. Run `composer run setup` — this installs the Composer and npm dependencies, copies
   `.env.example` to `.env`, generates the app key, migrates SQLite and builds the assets
3. Run `php artisan storage:link` — the seeded product photos are served from `/storage`
4. Optional: `php artisan demo:seed` for the full demo catalog
5. Run `composer run dev` — server, queue listener, log tail and Vite in one terminal

The commands behind step 2, if you want to run them by hand: `composer install`,
`cp .env.example .env`, `php artisan key:generate`, `php artisan migrate`,
`npm install && npm run build`. See the README's
[troubleshooting section](README.md#troubleshooting) when one of them fails.

## Branching Strategy
- Create feature branches from `main`
- Name format: `feature/description` or `bugfix/description`
- CI (`.github/workflows/laravel.yml`) runs on pushes/PRs to `main` and `develop`
- Request review before merging

## Coding Standards
- Follow PSR-12; use Laravel Pint for formatting:
  `vendor/bin/pint` to fix, `vendor/bin/pint --test` to check (CI enforces the latter)
- Run `composer test` before pushing (CI runs `php artisan test` on SQLite)
- Add or update Feature tests for the behavior you change — new modules should ship with
  a suite covering permissions, validation, and business rules
- Run `composer audit` after dependency changes; do not introduce new advisories