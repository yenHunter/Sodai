# Directory submissions

Day 21 of the plan: three legitimate Laravel/open-source directories where Sodai
qualifies, their current rules, and the copy to send. **Nothing here has been sent.**
Rules were read on 2026-12-04; re-check a form before submitting because field sets change.

Shared links:

- Repository — <https://github.com/yenHunter/Sodai>
- Live demo — **not deployed yet**. `README.md` promises the Railway URL once the first
  deploy finishes; until then use the repository link and say the demo runs locally with
  `composer run setup && php artisan demo:seed`. Never submit a placeholder URL.

## Status

| Directory | Route | Rules read | Verdict | Status |
|---|---|---|---|---|
| Made with Laravel | <https://madewithlaravel.com/submit> | Curated by Nifty Software GmbH; projects reviewed personally, prefer continuously supported work; ~6–8 week review; entries shared on X/Bluesky | Qualifies as an app built with Laravel | **Drafted — not sent.** Needs the owner's name/email and final demo URL |
| LibHunt | <https://www.libhunt.com/repo/submit> | Open-source project with a GitHub/GitLab repository; add by suggesting it as an alternative to an existing, relevant listing | Qualifies. Suggest as an alternative to Bagisto on the PHP E-commerce topic | **Drafted — not sent.** Needs the owner to confirm the comparison |
| Laraveled | <https://laraveled.com/register> | Free project submissions, account required; project pages carry description, category, Laravel version, tech stack, demo and repository | Qualifies in the E-commerce category | **Drafted — not sent.** Needs an account and final demo URL |

Evaluated and rejected (rules read the same day):

| Directory | Why Sodai does not qualify |
|---|---|
| `chiraggude/awesome-laravel` | Codebases need 500+ GitHub stars; Sodai has 1 |
| MadeWithWhat Laravel gallery | Auto-indexes repositories with at least 50 stars; Sodai has 1 |
| `awesome-selfhosted` | Needs a tagged release more than four months old and fully free software; Sodai has no tags and bundles commercially licensed themes |
| Built with Laravel (Tighten) | Lists organizations using Laravel, not open-source projects |
| `ziadoz/awesome-php` | Lists libraries and tools, not applications |

## Draft 1 — Made with Laravel

Submit at <https://madewithlaravel.com/submit>. Have the project name, URL, description,
tech stack and repository link ready; confirm the live field set and use the account
owner's email when the form opens.

**Name:** Sodai

**URL:** <https://github.com/yenHunter/Sodai> — replace with the Railway demo URL once it
is live.

**Category:** App / E-Commerce

**Short description (for the listing):**

> A single-vendor Laravel 13 storefront and admin panel with a variant catalog, two auth
> guards and 491 tests.

**Description:**

> Sodai is an open-source e-commerce platform split into a Blade storefront and a
> permission-gated admin panel. Products are modelled as a five-table variant graph — one
> mug in three colours and two sizes becomes six SKUs with their own stock — checkout runs
> in a single transaction with cash on delivery, and 65 granular permissions across five
> roles guard every admin action. The interesting part is the backend: thin controllers
> over a service layer, object-level ownership checks on customer resources, and a
> 491-test suite that pins the money math, stock locking and authorization edges down.
> It is a portfolio project rather than a hosted product, and the demo catalog is
> synthetic.

**Tech stack:** Laravel 13, PHP 8.3, Blade, Bootstrap 5.3, Vite 7, SQLite (MySQL-ready),
Spatie Laravel Permission, PHPUnit 12, Playwright

**Repository:** <https://github.com/yenHunter/Sodai>

**Notes for the reviewer:** Sodai's own code is MIT; the bundled UBold admin and Ekka
storefront themes are commercially licensed and excluded from that grant
(`THIRD-PARTY-NOTICES.md`). Screenshots and the cover card are in `docs/screenshots/`;
`case-study-card.png` works as the listing image.

## Draft 2 — LibHunt

LibHunt only adds missing projects through an existing comparison. Open
<https://www.libhunt.com/l/php/topic/ecommerce>, open **Bagisto**, then **Suggest
alternative** and submit the repository URL.

**Repo URL:** <https://github.com/yenHunter/Sodai>

**Comparison:** Bagisto (multi-vendor marketplace) → Sodai (single-vendor storefront +
admin). Be explicit that this is the smaller, readable option, not a marketplace:

> A smaller, single-vendor Laravel 13 storefront and admin panel you can read end to end:
> a five-table variant catalog, two auth guards and 491 tests. Not a multi-vendor
> marketplace.

**Note:** LibHunt imports the repository description and topics from GitHub, so the listing
will read "300+ tests" until the GitHub description is refreshed. That is accurate but
stale; update it with `gh repo edit --description` before submitting if the count matters.

## Draft 3 — Laraveled

Register at <https://laraveled.com/register> (name, email, password), then use the
site's submit-project flow under the account.

**Project name:** Sodai

**Tagline:**

> A single-vendor Laravel 13 e-commerce platform you can read end to end.

**Description:**

> Sodai pairs a Blade storefront with a separate, permission-gated admin panel. The catalog
> uses a five-table variant graph, so every colour/size combination has its own SKU, price
> and stock; checkout writes the order and its stock movements in one transaction; and
> 65 permissions over five roles decide what each admin can do. It is built to be read:
> thin controllers, a service layer that owns the business rules, and 491 tests covering
> checkout, refunds, coupons, imports and the authorization edges.
>
> The demo catalog is synthetic and the project is a portfolio piece, not a hosted
> product. Cash on delivery is the only payment method today.

**Category:** E-commerce

**Laravel version:** 13

**Tech stack:** Blade, Bootstrap 5.3, Vite, SQLite (MySQL-ready), Spatie Laravel Permission

**Repository:** <https://github.com/yenHunter/Sodai>

**Demo:** pending the Railway deploy; leave the field empty rather than pointing at a dead
URL.

**Image:** `docs/screenshots/case-study-card.png`

## Before sending

1. Deploy the demo from the PR #47 branch (or `main` after it merges — `main` still has the
   vulnerable framework version), then add its URL to `README.md` and replace every
   "pending" above. The repository-side checks are in the
   [deploy pre-flight audit](deploy-demo.md#pre-flight-audit-2026-12-04).
2. Use the owner's name and email, not a placeholder identity.
3. Send each form once, then record the date and any resulting URL in the table at the top
   of this file and in the plan's Day 21 entry.
4. Skip any directory that starts asking for payment, a reciprocal link, or stars Sodai
   does not have.
