# Laravel community showcases (Day 25)

Day 25 of the plan: "Post in relevant Laravel Discord showcase channels, Laracasts forum, or
similar communities. Ask for technical feedback, not stars." This is the venue check, the copy
for both, the replies to have ready and the checklist. **Nothing has been posted.**

Everything below was read on 2026-12-06 from:

- <https://laracasts.com/discuss/channels> (the channel list and each channel's description)
- <https://laracasts.com/discuss/channels/general-discussion/guidelines-for-posting-on-laracastscom>
  (a community-written guidelines thread from 2015, not official Laracasts rules — it says so itself)
- <https://discord.com/api/v9/invites/laravel?with_counts=true> (guild name, member count,
  verification level, the channel the invite lands in)
- Taylor Otwell, 2026-11-14: "The Laravel Discord is no longer going read-only. I turned over
  admin of the Discord to two community members this morning and it is now an unofficial,
  community-run Discord."

## What changed since the plan was written

The plan says "Laravel Discord showcase channels". Two corrections:

1. **The server is no longer first-party.** The invite `discord.gg/laravel` still resolves, but
   the guild behind it is named **"Laravel (Unofficial, Community Maintained)"** and its
   description says "Not officially associated with Laravel". It has 46,905 members and about
   3,300 online (invite API today). On 2026-11-14 the team announced it would go read-only on
   the 17th; Taylor Otwell reversed that the same day and handed admin to two community
   members. The moderation is volunteer labour now, which changes the etiquette: nobody there
   owes a portfolio project a reply, and removing a promotional post costs a moderator two
   clicks.
2. **Laracasts has no showcase channel.** Its 29 channels are Laravel, General, Eloquent, Vue,
   Code Review, Testing, Livewire, JavaScript, Requests, Feedback, Forge, Servers, Mix, Tips,
   Nova, PHP, Spark, Inertia, Lumen, Filament, Guides, Vite, Design, Envoyer, Vapor, DevOps,
   React, Reverb and AI. The two that accept shared work are **Tips** (2,027 threads: *"Have a
   tip, trick, or article that you'd like to share with the rest of the community? Post away!"*)
   and **Guides** (656 threads, identical description). `Feedback` is explicitly for the
   Laracasts site, not for your project.

The plan's "or similar communities" leaves room: Laravel.io's forum is the third option, and
the Laravel docs still list it as a support channel. It has no showcase category either (it is
tag-driven: `#architecture`, `#testing`, `#security`), so it is a fallback, not a first choice.

## Venues

| Venue | Size | Shape | Verdict |
|---|---|---|---|
| Laracasts → **Tips** | 2,027 threads, slow-moving | a written thread with a question at the end | **Primary.** Persistent, searchable, and the channel description invites exactly this |
| Laravel Discord | 46.9k members, ~3.3k online | one short message, real-time replies | **Second**, only in a channel the rules set aside for it |
| Laravel.io forum | 19.7k threads | Q&A with tags | Optional third |

The day's completion condition is *"the project is shared in at least one genuine community
space"*. One good thread satisfies it; three posts in a week does not make it better, and the
plan's own guardrail says not to spam communities.

## Rules checked

### Laracasts

| Guideline | What it means here |
|---|---|
| "Choose the right Channel" — Tips is for posting tips *to* the community, not asking for tips | A project write-up belongs in Tips, not Laravel or General. Asking "what do you think of my project" in the Laravel channel is the misfire this rule is about. |
| "Do not BUMP" | No reply to your own thread to push it up. If someone asks a follow-up, answer it; otherwise leave it. |
| "Be polite… not a commercial platform" | No pricing, no "hire me", no call to action beyond "the code is here". |
| "Don't hijack an existing thread" | New thread, not a reply under someone else's variant-schema question. |
| "Accept answers" | Mark the useful reply if the thread becomes a Q&A about your schema. |

Nothing in the guidelines forbids sharing your own project; the channel description invites it.
The thread has to be written as something a reader can use, which is why the copy below leads
with two tests they can copy rather than with the product.

### Laravel Discord

The rules live in the server's `#rules` channel, which the invite lands on and which is **not
readable without joining** — the public invite API returns the guild, its verification level and
the member count, not channel contents. So this file cannot quote them, and the checklist below
treats reading `#rules` as step one rather than an assumption.

What the public metadata does establish:

- **Verification level 4 (highest)** with a member gate: a brand-new Discord account may not be
  able to post until it has a verified phone number. Verify before the day you plan to post.
- **Community-run since 2026-11-14.** Moderators are volunteers; a project link in the wrong
  channel is the fastest way to get it deleted, and there is no first-party account to appeal to.
- **The server has a `#rules` channel and onboarding prompts.** Read them; look for a channel
  whose topic is projects, showcases or off-topic chat.

If no channel there is meant for sharing a project, **do not post it**. Ask a moderator in the
general channel whether there is a place for it, and if the answer is no, Laracasts alone
completes Day 25. Posting a repository link into a help channel is the exact behaviour the
plan's guardrails rule out.

## Copy: Laracasts Tips

Thread title — pick one:

| Title |
|---|
| `Two identity tables, a five-table variant graph and 66 permissions: a Laravel 13 build` |
| `Sodai: a Laravel 13 shop where the schema is the interesting part — 530 tests, and what I'd change` |
| `I built an open-source Laravel 13 e-commerce platform — I'd like pushback on the variant model` |

Use the first. It names three things a Laravel reader can argue with and promises nothing.

Body (1,651 characters, about 250 words):

```text
Sodai is a portfolio project I finished this week: a single-vendor shop in Laravel 13 — Blade storefront, a separate admin panel on its own guard, 66 permissions. I am not selling anything. I am posting it because two of the tests might be useful to someone else, and because I want pushback on one schema decision.

**Two tests I would copy into any admin panel**

- A router sweep that walks the admin route file and fails when an admin route has no permission middleware. It caught the queue and log screens, which only checked the role inside the controller — any signed-in admin could open them by URL.
- A menu test that renders the sidebar as a low-privilege role and asserts every hidden link really answers 403. That is what keeps the Blade directives and the route middleware reading the same permission strings instead of drifting apart.

**The part I am unsure about**

Variants are a five-table graph — option → option value → variant, joined through a pivot — with a cached price/stock range kept on the product row. It makes "Charcoal / 450 ml" impossible to duplicate and gives every combination its own stock, at the cost of five tables to keep consistent and a cache to invalidate. For a shop that will never have more than a few hundred SKUs, is the graph worth it over a JSON column with a unique index?

Run it locally: `composer run setup`, `php artisan demo:seed`, `composer run dev`. There is no hosted demo yet, and the README has the step-by-step. Code: github.com/yenHunter/Sodai — the longer write-up and the two technical articles are linked from there.

Happy to answer anything about the schema, the guards or the tests.
```

Notes:

- The opening paragraph is deliberately different from the Show HN and r/laravel bodies. Those
  lead with the four decisions; this one leads with the two tests. The same text pasted into
  every venue is the thing readers notice first.
- The question at the end is real, not rhetorical. It is also the only thing that makes the
  thread a discussion rather than an announcement.
- Paste the Dev.to case-study URL where the last paragraph mentions the write-up once Day 16 is
  live; until then the repository link is enough.

## Copy: Discord

One message, 686 characters against Discord's 2,000 limit, with `demo.gif` attached. Only
in a channel whose topic allows it.

```text
**Sodai** — an open-source Laravel 13 e-commerce platform: Blade storefront, a separate admin guard, 66 granular permissions, a five-table variant graph, 530 tests.

Finished it this week as a portfolio project; nothing for sale. The interesting part is the schema, not the CRUD: one mug in 3 colours × 2 sizes is 6 SKUs with their own stock and price, and order lines snapshot the SKU and rendered options so old orders still render after the catalog changes.

Two things I would like a second opinion on: the option-value pivot versus a JSON column at a few hundred SKUs, and whether two identity tables earn their duplicated middleware at this size.

Code: github.com/yenHunter/Sodai
```

Notes:

- Discord has no headings; bold and line breaks are the whole formatting vocabulary. Long
  messages get folded behind "Read more", so this stays short enough to be read in the channel.
- Attach the GIF to the message rather than posting a link to it. It is about 2 MB, well inside
  the free upload cap.
- One message, no thread unless somebody asks a question worth a thread, no `@everyone`, no role
  pings, no follow-up "still looking for feedback" post. The rules are not public from outside,
  which is precisely why the message stays this small.

## Replies to have ready

**"This is just self-promotion."** — It is; I posted once, in the channel meant for it, and the
question at the end is the reason. If the answer is that this venue does not want project posts,
I will take it down.

**"No live demo?"** — Correct, and it is the weakest part. The Docker/Railway deployment is
written and verified against a production-mode SQLite volume but not published. Until then
`composer run setup && php artisan demo:seed && composer run dev` is the whole install.

**"Why not Bagisto / Lunar / Aimeos?"** — Better choices for production, and I would say that in
a client meeting. Sodai is deliberately one vendor, one currency, one payment method, small
enough that one person can read all of it. The content is the decisions, not the feature count.

**"Five tables for variants is overkill."** — Possibly — that is the question I am asking. The
pivot's unique index is what makes a duplicate combination impossible; a JSON column would move
that guarantee into application code. What I am unsure about is whether that trade is worth it
below a few thousand SKUs.

**"66 permissions for one shop?"** — The granularity buys one property: the route and the button
read the same string, so a support agent who may change an order's status but not delete it gets
exactly those two controls. A test fails when the two lists drift.

**"Does the router sweep actually prove anything?"** — It proves the middleware is declared on
every admin route, not that the permission strings are the right ones. It caught two real
screens that were guarded only in the controller, which is why it exists.

## Posting mechanics

- **Order:** Laracasts first, Discord second (and only if allowed). One venue already satisfies
  Day 25; the second is a bonus, not a requirement.
- **Timing:** after Day 16's case study is live and PR #47 has merged. Not the same day as Show
  HN, r/laravel or the LinkedIn/X posts — four launch posts in a week from one person reads as a
  campaign.
- **Laracasts:** one thread in Tips, meaningful title, no bump, answer within the day, mark the
  helpful reply. Account needed; sign in before you start writing so a draft is not lost.
- **Discord:** join, read `#rules`, verify the account if the gate asks for it, find the right
  channel, post once. Do not DM members with the link, do not repeat the post in another channel,
  and do not repost within a month.
- **Both:** ask for feedback, never for stars or upvotes — the plan's guardrail and the only way
  this stays a genuine community post.

## Before posting

1. Merge PR #47 so the README and `docs/` links in the copy resolve.
2. Publish the case study (Day 16) and paste its URL where the copy says "write-up".
3. Deploy the Railway demo if possible (Day 9); if it is live, add the URL to both copies.
4. Re-check the numbers against a green CI run: 530 tests / 2,248 assertions, 66 permissions,
   20 groups, 5 roles.
5. Upload `docs/screenshots/demo.gif` with the Discord message and attach
   `docs/screenshots/product-variants.png` to the Laracasts thread; both platforms prefer an
   upload to a hotlink.
6. Read the Discord `#rules` yourself — this file cannot quote them — and confirm the channel
   you are about to post in is the one for shared projects.
7. Confirm the day's condition: one genuine space, and the feedback gets recorded.

## After posting

- Record the thread URL and date in the plan's Day 25 entry, and the Discord channel if the post
  goes there.
- Copy substantive replies into the Day 26 triage list (bugs, confusing setup, doc gaps, feature
  requests) rather than answering and forgetting — the plan asks for feedback, not applause.
