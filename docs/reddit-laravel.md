# r/laravel post (Day 23)

Day 23 of the plan. This is the post, the replies to write before submitting, and the checks to
run first. **Nothing has been posted.**

The subreddit rules below were read on 2026-12-05 from <https://www.reddit.com/r/laravel>
(rule list in the sidebar / About tab). Third-party rule summaries also suggest asking the
moderators first; that is not in the published rules, but a two-line modmail costs nothing and
is recorded as the safer path.

## What the rules allow

| Rule | What it means for this post |
|---|---|
| 1. Must be about Laravel | Sodai is Laravel 13, Blade, Eloquent, Spatie permissions, queues and a scheduled command. Fine. |
| 2. Be civil | No issue. |
| 3. Don't spam / no clickbait | The operative rule: *"Self-promotion is fine if it's valuable — don't post back-to-back or drop links without engaging."* Titles must convey the topic; no link in the title; disclose that it is mine; stay and answer. |
| 4. No help/support posts | Write it as a discussion of a design, not "please help me fix my app". Questions go in the weekly help thread. |
| 5. No help-wanted / hiring | Not applicable. |

So the shape is: **one text post**, technical, first person, the repository and the screenshots
inside the body rather than as the title link, and a real comment presence afterwards. No
second promotional post that week — "don't post back-to-back" is the rule most likely to get
this removed, and Day 22's Show HN plus Day 24's LinkedIn/X posts are already in the same
window.

## Before posting

1. **Merge PR #47.** The case study, both articles and the architecture diagram are on
   `feature/week3-content`; `blob/main/docs/…` links from the post 404 until it merges
   (verified today).
2. **Deploy the Railway demo if possible** (Day 9). Without it the post has to say "clone and
   run it", which is the weakest sentence in the body. If the demo is live, swap the "Trying
   it" paragraph for the URL and keep the commands as the second option.
3. **Re-check the numbers against a green CI run:** 508 tests / 2,137 assertions, 66
   permissions across 20 groups, 5 roles, 8 products / 22 variants / 14 demo orders.
4. **Screenshots ready to upload** (Reddit-hosted, not hotlinked):
   `docs/screenshots/product-variants.png` (the variant matrix, which is the post's subject),
   `docs/screenshots/admin-roles-permissions.png` (the 66-permission matrix). Optionally
   `docs/screenshots/admin-orders.png`.
5. Post at least a day apart from Show HN, and not on the same day as the LinkedIn/X posts.

## Title

Reddit shows the title alone in the feed, and the rules ask it to convey the topic. Under 300
characters; these are 60–90.

| Title | Chars |
|---|---|
| `I built a Laravel 13 e-commerce platform to explore variant modelling, dual auth guards and RBAC — 508 tests, source and notes in the comments` | 147 |
| `Variant modelling, two auth guards and route-level RBAC in a Laravel 13 shop — what I'd do differently after 508 tests` | 122 |
| `A Laravel 13 storefront + admin where the interesting part is the schema, not the CRUD — 508 tests` | 100 |

Use the second. It names three concrete topics a Laravel reader can argue with, and it does
not promise a product. No link in the title, no "check out my project", no emoji.

## Body

> I spent the last few weeks finishing a portfolio project I started months ago: Sodai, a
> single-vendor e-commerce platform in Laravel 13 / PHP 8.3. Blade storefront for customers,
> separate admin panel behind its own guard, 66 granular permissions. It is not a product —
> cash on delivery only, synthetic demo data — so the parts worth discussing are the decisions
> underneath.
>
> **The variant schema.** A mug in three colours and two sizes is six SKUs with six stock
> counts. I used a `product_variants` table plus an option/option-value pivot instead of a JSON
> column: the pivot's unique index is what makes "Charcoal / 450 ml" impossible to duplicate,
> and `PricingService` reads a cached price/stock range on `products` so listings don't join six
> tables. The cost is a per-product N+1 when rendering `has_variants`, and "one value per
> option" is enforced by the form, not the database. If I started again I would probably keep
> the pivot but cache the flag on the product row.
>
> **Two identity tables.** `User` on the `customer` guard, `Admin` on the `admin` guard, with
> separate password brokers and a TOTP flow on admin. With one `users` table, a single missing
> `where('is_admin', false)` in a storefront query is an admin session. The price is duplicated
> middleware and two reset flows.
>
> **RBAC at the route, mirrored in the UI.** Every admin route declares
> `permission:resource.verb`; a small middleware short-circuits for `super-admin` and supports
> "any of" for the few screens that need two. The sidebar and row actions read the same strings
> through Blade directives, and two tests pin the two lists together: one walks the router and
> fails when an admin route has no permission middleware (it caught the queue and log tools,
> which only checked the role inside the controller), the other renders the menu as a
> low-privilege role and asserts every hidden link really answers 403.
>
> **Checkout.** `lockForUpdate()` on variants and coupons, one `DB::transaction`, mail queued
> after the commit. On SQLite `lockForUpdate()` compiles to an empty string — the lock exists
> for MySQL, which the config supports. That is stated in the write-up rather than left as an
> implied guarantee.
>
> **Trying it:** `composer run setup`, `php artisan demo:seed`, `composer run dev` gives the
> full seeded catalog and both logins; the README has the step-by-step. There is no hosted demo
> yet — the Docker/Railway setup is written and verified locally but not deployed.
>
> Source: github.com/yenHunter/Sodai — case study (with the tradeoffs I would reverse) and two
> longer articles on the variant schema and the permission model are linked from the README.
> It is my project, so treat the enthusiasm accordingly.
>
> I would most like pushback on two things: is the option-value pivot worth it against a JSON
> column for shops that will never have more than a few hundred SKUs, and does the two-table
> auth split earn its duplication at this size?

## Replies to write before posting

The same answers as the Show HN draft, shortened for a comment thread. Reddit rewards the
author showing up and conceding real limits.

**"No live demo?"** — True, and it is the weakest part. The deployment is built and verified
against a production-mode SQLite volume but not published; a one-click URL is next. Until
then `composer run setup && php artisan demo:seed && composer run dev` is the whole install.

**"Why not Bagisto / Lunar / Aimeos?"** — They are better choices for production and I would
say so in a client meeting. Sodai is deliberately one vendor, one currency, one payment method,
small enough that one person can read all of it. The content is the decisions, not the feature
count.

**"66 permissions for one shop is over-engineering."** — Possibly. It buys one property: the
route and the control read the same string, so a support agent who may change an order's status
but not delete it gets exactly those two buttons, and the mismatch is caught by a test rather
than by a 403 in front of a customer.

**"Tests that assert 403 are theatre."** — The 403 tests are the ones that caught a real
regression: the queue and log pages were guarded only inside the controller, so any signed-in
admin could reach them by URL. The router sweep exists because of that.

**"Paid themes in an open-source repo?"** — They came with the original build. MIT covers my
code, `THIRD-PARTY-NOTICES.md` excludes UBold and Ekka, and replacing them is a prerequisite
for calling the repo free software. Making the repo fully open source is on the list, not
done.

**"SQLite in an e-commerce project?"** — Fine for a demo and for tests; the row locks only mean
something on MySQL, which the config supports. Stated in the article instead of implied.

## Posting mechanics

- Text post, not a link post: the rules dislike link drops, and a text post lets the body carry
  the context before the repository URL.
- Weekday morning, US Eastern. Avoid the same day as the Show HN and the LinkedIn/X posts.
- Flair: pick the subreddit's showcase/"Show & Tell" flair if one exists; otherwise leave it
  unset. Do not invent a promotion flair.
- Optional but cheap: modmail the moderators with the link and one line of context before
  posting, since third-party summaries read r/laravel as "ask first". It costs two minutes.
- Do not ask for upvotes anywhere, and do not post the same text that went to HN — a
  cross-posted body reads as a drive-by.
- Stay in the thread for the first few hours; answer the schema question with the actual
  tradeoff, not a defence.
- The day's "Done when" is *the post is live and feedback is recorded*: copy each substantive
  comment into the Day 26 triage list (bugs, confusing setup, doc gaps, feature requests)
  rather than answering and forgetting.

## After posting

- Record the URL and the date in the plan's Day 23 entry.
- Day 26 turns the comments into issues; anything that is a real bug gets fixed in Day 27.
