# Directory submissions

Day 21 of the plan: three legitimate Laravel/open-source directories where Sodai
qualifies, their rules, and the copy sent. **Three submissions were sent on 2026-12-05**
through the directories' public guest forms — no directory accounts were created and
nothing was paid for. Rules were read on 2026-12-04 and re-checked on 2026-12-05; re-check
a form before re-submitting because field sets change. The copy below is what was actually
typed, and it says "491 tests" because that is what the suite had that morning — it is 521
now, so the GitHub description (which LibHunt imports) was refreshed to match. It also says
"65 permissions" and the model has 66 since `system.view` was added for the queue and log
tools; the listings read the repository, not this file.

Shared links:

- Repository — <https://github.com/yenHunter/Sodai>
- Live demo — **not deployed yet**. `README.md` promises the Railway URL once the first
  deploy finishes; until then use the repository link and say the demo runs locally with
  `composer run setup && php artisan demo:seed`. Never submit a placeholder URL.

## Status

| Directory | Route | Result |
|---|---|---|
| LibHunt | <https://www.libhunt.com/repo/submit> | **Live** — auto-approved on submission, 2026-12-05: <https://www.libhunt.com/r/Sodai> |
| Made with Laravel | <https://madewithlaravel.com/submit> | **Submitted 2026-12-05** — "Thanks for submitting your project"; personal review, ~6–8 weeks, e-mail notification on publish |
| MadeWithWhat Laravel gallery | <https://madewithwhat.net/laravel/submit> | **Submitted 2026-12-05** — "Submission received"; review within 48 hours |
| Laraveled | <https://laraveled.com/register> | **Not sent** — account required, and creating one under the owner's e-mail would mean inventing a password for them |
| LaravelMade | <https://laravelmade.com/start/project> | **Blocked by their site** — the guest form's reCAPTCHA throws `Invalid action name` and the form never submits, in any browser |
| SaaSHub | <https://www.saashub.com/services/submit> | **Left to the owner** — the form says an AI agent should ask its operator to submit instead |

Evaluated and rejected (rules read 2026-12-04):

| Directory | Why Sodai does not qualify |
|---|---|
| `chiraggude/awesome-laravel` | Codebases need 500+ GitHub stars; Sodai has 1 |
| `awesome-selfhosted` | Needs a tagged release more than four months old and fully free software; Sodai has no tags and bundles commercially licensed themes |
| Built with Laravel (Tighten) | Lists organizations using Laravel, not open-source projects |
| `ziadoz/awesome-php` | Lists libraries and tools, not applications |

MadeWithWhat was on that list as "auto-indexes repositories with at least 50 stars", which
turned out to describe its automated import only: the gallery also takes manual submissions
of any open-source repository, and that is the form used above.

## Sent — LibHunt

Route taken: <https://www.libhunt.com/repo/submit> (the "Submit a project" form linked from
the footer), not the "suggest an alternative" flow on the Bagisto page. It needs no account,
only the repository URL and a few details. Approved automatically, no review queue.

**Repository:** <https://github.com/yenHunter/Sodai>

**Name:** Sodai

**Description:**

> Sodai is a single-vendor Laravel 13 e-commerce platform: a Blade storefront plus a
> permission-gated admin panel, a five-table variant catalog and 491 tests.

**Topics:** laravel, php, ecommerce, admin-dashboard, open-source

**Programming language:** PHP · **License:** MIT · **Self-hosted:** yes

Website and docs URLs were left empty on purpose — the demo is not live, and the repository
is the only real project URL. LibHunt imports the description and topics from GitHub on its
own as well; the GitHub description ends "…and 521 tests" (refreshed on 2026-12-06 after the
sidebar and router-sweep tests were added), so the listing re-imports the current figure
rather than 491.

## Sent — Made with Laravel

Submitted at <https://madewithlaravel.com/submit> on 2026-12-05. Guest form; the only
personal detail is an e-mail address for the review, which was the address on the commits.

**Project Title:** Sodai

**Description:** A single-vendor Laravel 13 storefront and admin panel: a five-table variant
catalog, two auth guards, 65 granular permissions and 491 tests.

**Tech Stack:** Laravel 13, PHP 8.3, Blade, Bootstrap 5.3, Vite 7, Spatie Laravel Permission,
SQLite (MySQL-ready), PHPUnit 12, Playwright

**Project Link:** <https://github.com/yenHunter/Sodai> — the form requires a website, landing
page or demo URL, and the repository is the only one that exists until the demo is deployed.
Replace it with the demo URL through their "Request project update" link once it is live.

**GitHub Repo:** <https://github.com/yenHunter/Sodai>

**Notes for the reviewer (not a form field):** Sodai's own code is MIT; the bundled UBold
admin and Ekka storefront themes are commercially licensed and excluded from that grant
(`THIRD-PARTY-NOTICES.md`). Screenshots and the cover card are in `docs/screenshots/`;
`case-study-card.png` works as the listing image.

## Sent — MadeWithWhat Laravel gallery

Submitted at <https://madewithwhat.net/laravel/submit> on 2026-12-05, in the E-commerce
category. The form posts JSON to the site's `/api/submit` endpoint and shows an inline
success message; there is no confirmation e-mail, so the visible "Submission received" is
the only receipt.

**Repository:** <https://github.com/yenHunter/Sodai>

**Name:** Sodai

**Short description:** A single-vendor Laravel 13 storefront and admin panel with a
five-table variant catalog, two auth guards, 65 permissions and 491 tests.

**Category:** E-commerce · **Demo:** left empty (not deployed yet)

## Draft — Laraveled (not sent)

Register at <https://laraveled.com/register> (name, e-mail, password), then use the site's
submit-project flow under the account. The copy is ready:

**Project name:** Sodai

**Tagline:**

> A single-vendor Laravel 13 e-commerce platform you can read end to end.

**Description:**

> Sodai pairs a Blade storefront with a separate, permission-gated admin panel. The catalog
> uses a five-table variant graph, so every colour/size combination has its own SKU, price
> and stock; checkout writes the order and its stock movements in one transaction; and
> 66 permissions over five roles decide what each admin can do. It is built to be read:
> thin controllers, a service layer that owns the business rules, and 521 tests covering
> checkout, refunds, coupons, imports and the authorization edges.
>
> The demo catalog is synthetic and the project is a portfolio piece, not a hosted
> product. Cash on delivery is the only payment method today.

**Category:** E-commerce · **Laravel version:** 13

**Tech stack:** Blade, Bootstrap 5.3, Vite, SQLite (MySQL-ready), Spatie Laravel Permission

**Repository:** <https://github.com/yenHunter/Sodai>

**Demo:** pending the Railway deploy; leave the field empty rather than pointing at a dead
URL.

**Image:** `docs/screenshots/case-study-card.png`

## Still to do

1. Deploy the demo from the PR #47 branch (or `main` after it merges — `main` still has the
   vulnerable framework version), then add its URL to `README.md`, to the LibHunt "Edit
   details" page and to Made with Laravel's "Request project update" form. The
   repository-side checks are in the
   [deploy pre-flight audit](deploy-demo.md#pre-flight-audit-2026-12-04).
2. Watch for the two review outcomes: Made with Laravel (e-mail, ~6–8 weeks) and
   MadeWithWhat (within 48 hours). Record the resulting URLs in the table above.
3. Laraveled still needs an account under the owner's name and e-mail; SaaSHub asks that the
   owner submit it personally rather than an agent.
4. Skip any directory that starts asking for payment, a reciprocal link, or stars Sodai does
   not have.
