<!--
Thanks for the pull request. Keep this short — the reviewer reads the diff too.
Security problems do not belong in a pull request description; see SECURITY.md.
-->

## What changed

<!-- One or two sentences. The diff shows how; this says why. -->

## Related issue

Closes #

<!-- No issue? Say why the change does not need one — a typo or a one-line fix. -->

## How it was checked

<!-- What you ran and what you saw. "CI will catch it" is not a check. -->

- [ ] `vendor/bin/pint --test`
- [ ] `composer test` — the whole suite, not a filter
- [ ] `npm run build`
- [ ] `npm run test:e2e` — if a flow that a browser can reach changed
- [ ] `composer audit --locked` — if dependencies changed
- [ ] Looked at the affected page or screen, not only the tests

## The six CI jobs

All six have to be green before this merges. The browser and Docker jobs are the two that
surprise people: the browser job seeds its own SQLite database and runs Playwright, and the Docker
job builds the demo image, boots it on a volume and walks the storefront.

| Job | What it proves |
|---|---|
| Static checks | `vendor/bin/pint --test` — PSR-12 |
| Tests (8.3) | `php artisan test --stop-on-failure` on SQLite |
| Assets | `npm ci && npm run build` produces the Vite manifest |
| Browser tests | Playwright against a seeded database: checkout, admin, auth |
| Advisory scan | `composer audit --locked` |
| Docker image | the image builds, boots on a volume and serves the storefront |

## Review expectations

- One logical change per pull request. A refactor the fix does not need belongs in its own PR.
- New behaviour has a Feature test in `tests/Feature`; anything touching authentication,
  permissions, uploads or rendered HTML needs its test in this change.
- If a command, route, permission or count changed, the docs that quote it change here too —
  `README.md`, `docs/`, and `.github/project-instructions.md` for the backlog.
- No new dependency advisories, and never `npm audit fix --force`.
- The maintainer merges; do not merge your own pull request or force-push a branch under review.
- [CONTRIBUTING.md](../CONTRIBUTING.md) has the setup steps, the branch names and the commit rules.

## Screenshots

<!-- For anything visible: before and after, at the width you tested. Delete this section if
nothing visual changed. -->
