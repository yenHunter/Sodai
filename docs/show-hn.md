# Show HN

Day 22 of the plan. This is the post, the first comment, the replies to the questions the
thread will ask, and the checks to run before submitting. **Nothing has been submitted.**
Rules below were read on 2026-12-05 from <https://news.ycombinator.com/showhn.html>.

## Go / no-go

Show HN is for "something you've made that other people can play with", and the guidelines
are explicit that if the work "isn't ready for users to try out, please don't do a Show HN".
Sodai is runnable — `composer run setup`, `demo:seed`, `composer run dev` gives the full
seeded catalog — so it qualifies as something people can run on their computers. But every
visitor has to install PHP 8.3, Composer and Node before they see a page, and the thread
will say so.

Two ways to post, in order of how well they will land:

1. **After the Railway demo is live** (preferred). The post points at a URL a reader can
   open in one click, and the local instructions become the footnote for people who want to
   read the code. This is also what Day 9 still needs.
2. **Now, with the caveat in the first line of the comment.** Honest, and some readers will
   clone it, but expect the top comment to be "no demo?" and write the reply before you
   post it, not after.

Either way, merge PR #47 first: the case study, the two articles and the architecture
diagram it links are on that branch, so `blob/main/` links from the thread 404 today.

## Title

The plan's example ("300+ tests") is stale — the suite is 491 tests. HN truncates around 80
characters, so:

| Title | Chars |
|---|---|
| `Show HN: Sodai – Open-source Laravel e-commerce platform with 491 tests` | 71 |
| `Show HN: Sodai – A Laravel e-commerce platform with a five-table variant graph` | 78 |
| `Show HN: Sodai – Laravel storefront, admin panel and 491 tests` | 62 |

Use the first unless the demo is live, in which case the second is the better hook. No
"please upvote", no superlatives, no "I built"; HN titles are descriptions.

## Submission fields

- **URL:** `https://github.com/yenHunter/Sodai` (or the live demo once it exists — a URL
  that returns a working page beats a repository every time on this site).
- **Title:** as above.
- **Text:** HN has either a URL or a text body, not both. Submit the URL, then immediately
  add the first comment below as a reply to your own submission. That is the normal Show HN
  shape and keeps the link clickable from the title.

## First comment

> Hi HN. Sodai is an open-source, single-vendor e-commerce platform in Laravel 13 / PHP 8.3:
> a Blade storefront for customers, and a separate admin panel behind its own auth guard and
> 65 granular permissions. It is a portfolio project, not a product — cash on delivery only,
> synthetic demo data — but the parts I care about are the ones a CRUD tutorial skips.
>
> **Trying it.** There is no hosted demo yet. The Docker/Railway deployment is written and
> verified against a production-mode SQLite volume, but it has not been published, so the
> only way to see it today is locally, and it needs PHP 8.3, Composer and Node 20:
>
> ```
> git clone https://github.com/yenHunter/Sodai.git && cd Sodai
> composer run setup && php artisan storage:link && php artisan demo:seed
> composer run dev
> ```
>
> Then `demo-admin@example.com` / `Demo#12345` for the admin, `demo-customer@example.com` for
> the storefront. Eight products, 22 variant SKUs, 14 orders across every status, a refund, a
> coupon and a review waiting for moderation. I would rather lead with that caveat than have
> you find it on the click.
>
> **Four things that might be interesting even if you don't care about e-commerce:**
>
> 1. **Variants are a graph, not columns.** A mug in three colours and two sizes is six rows
>    in `product_variants`, each with its own SKU, price, stock and image, joined to
>    `product_option_values` through a pivot; the product row only caches min/max price and
>    total stock. The tradeoff is five tables to keep consistent and a cache to invalidate;
>    the reason is that "Sage / 350 ml has 26 units" is a fact about a combination, not about
>    a column. Order lines snapshot the product name, SKU and rendered options, and the
>    variant foreign key is `nullOnDelete`, so old orders still render after the catalog
>    changes.
> 2. **Two identity tables instead of `users.is_admin`.** Customers are on the `customer`
>    guard (`User`), staff on the `admin` guard (`Admin`), with separate password brokers and
>    token lifetimes. It costs duplicated middleware; it means a customer session has no row
>    that could satisfy an admin route.
> 3. **Checkout is one transaction or nothing.** Every cart line is re-read with
>    `lockForUpdate()` inside `DB::transaction`, availability and stock are re-checked against
>    that row rather than the cart, the coupon is locked and re-validated, and the
>    confirmation mail is queued *after* the commit so a mail outage cannot roll back an
>    order.
> 4. **The tests are the spec.** 491 tests / 1,992 assertions in about 48 seconds: stock
>    exhaustion discovered after add-to-cart, a variant deactivated mid-session, coupon
>    per-user limits, a queued confirmation actually delivered by a worker, the HTML
>    sanitizer against a payload that tries to break out of its `<script>` tag, and the demo
>    write guard.
>
> **What is not finished, in the same spirit:** COD only, no payment gateway; the admin
> sidebar is not permission-gated, so a support user meets a 403 instead of a missing menu
> item; the CSP still allows `'unsafe-inline'` because of the bundled themes; `lockForUpdate()`
> compiles to an empty string on SQLite, so the row-lock guarantee is reasoned and tested for
> logic but not stress-tested under concurrent load; and the two ThemeForest themes (UBold
> admin, Ekka storefront) are committed but excluded from the MIT grant, so this is not
> strictly free software.
>
> I would most like feedback on the variant schema (is the option-value pivot worth it
> against a JSON column?) and on whether the two-table auth split is worth the duplication in
> a project this size. Architecture diagram, the case study and two long articles are linked
> from the README.

## Replies to write before posting

HN rewards the author being present and specific. Keep answers short, concede real
limitations, and never argue about the premise.

**"No demo? Why should I install anything?"** — Fair, and it is the weakest part of the
post. The hosted demo is built but not deployed; a one-click URL is the next thing on the
list. Meanwhile the repository is the artifact: `composer run setup` is three commands and
seeds the whole catalog.

**"Why not Bagisto / Lunar / Aimeos?"** — Those are real platforms and better choices for
production. Sodai is deliberately one vendor, one currency, one payment method, sized so a
single person can read all of it. The interesting content is the decisions, not the feature
count.

**"Does `lockForUpdate()` do anything on SQLite?"** — No; it compiles to an empty string and
SQLite serialises writers at the database level. The lock exists for MySQL, which the config
supports. This is stated in the article rather than hidden, and concurrent-load testing is on
the list.

**"Isn't 65 permissions over-engineering for one shop?"** — Possibly. The granularity buys
one thing: the route and the button read the same string, so a support agent who may change
an order's status but not delete it sees exactly those controls. Coarser flags move that
decision into Blade templates, where it drifts.

**"Two tables, two guards — why not one `users` table with a role?"** — Asymmetric failure
modes. With one table, one missing `where('is_admin', false)` in a storefront query is an
admin session. The cost is duplicated middleware and two password brokers, paid once.

**"Is it production ready?"** — No, and the README says so: COD only, no queue worker
supervision story beyond the provided supervisor config, no horizontal scaling (SQLite and a
local volume), themes that need replacing for a commercial launch.

**"Why paid themes in an open-source project?"** — They were part of the original build; MIT
covers my code and `THIRD-PARTY-NOTICES.md` excludes them. Replacing them is a prerequisite
for calling the repo fully open source.

**"What did you learn?"** — Three things, all in the case study: build the demo mode first,
write the onboarding doc before the features (half the late bugs were documented-setup bugs),
and start with a nonce-based CSP instead of retrofitting one into a bundled theme.

## Posting mechanics

- Post on a weekday morning, US Eastern (roughly 8–10am), when the new page turns over
  fastest. Avoid Friday afternoon and weekends.
- Do not ask anyone to upvote or comment; that is explicitly against HN's rules and gets
  threads killed.
- Stay in the thread for the first three or four hours. Reply to criticism with the specific
  fact, not with a defence of the project.
- If it gets no traction, HN permits re-submitting later; do not delete and repost the same
  link within a day.
- The plan's completion condition is "every substantive question has a reply" — keep a list
  in the thread notes and answer the ones that arrive overnight too.

## Before submitting

1. Merge PR #47 so the `blob/main/docs/…` links in the first comment and the README resolve.
2. Deploy the Railway demo if possible; if it is live, replace the "Trying it" paragraph and
   the URL field, and keep the local commands as the secondary path.
3. Re-check the counts in the comment against a green CI run (491 tests, 1,992 assertions,
   65 permissions, 19 groups, 5 roles, 8 products, 22 variants, 14 orders).
4. Title under 80 characters, starts with `Show HN:`, no exclamation marks.
5. Open the repository in a private window once: README images, the GIF and the docs links
   all load while signed out.
