# Day 24 — the LinkedIn and X launch posts

Day 24 of the plan: "Use the short GIF, the case study, and one specific technical detail.
Avoid identical copy across platforms." Both posts below are drafts. **Nothing has been posted.**

The two platforms get different posts on purpose. LinkedIn gets the GIF and the
architecture-as-decisions narrative, because that feed scrolls slowly and rewards a story. X
gets a still card and a thread that opens on the schema, because that feed rewards a specific
claim. Only the links and the claims about the code are shared; no sentence is.

## Assets

| File | Where it goes | Notes |
|---|---|---|
| `docs/screenshots/demo.gif` | LinkedIn, attached to the post | ~2.0 MB, so it autoplays in the feed and is well under X's 15 MB GIF limit too |
| `docs/screenshots/case-study-card.png` | X, attached to the first post | 2400×1254, the same card used as the Dev.to cover |
| `docs/screenshots/product-variants.png` | X, attached to the schema post if you prefer a screenshot to prose | optional |

Upload the files to the platform rather than hotlinking `raw.githubusercontent.com`. Both
platforms resize images, and a link preview competing with an attachment looks broken.

## Before posting

1. **Merge PR #47.** The case study link in both posts is the Dev.to URL, so this only matters
   if you fall back to the repository draft — `blob/main/docs/case-study.md` 404s until the
   Week 3 PR merges.
2. **Publish the case study first** (Day 16). Both posts link to it; there is nothing to point
   at until it is live. Paste that URL where `<case study URL>` appears below.
3. **Deploy the Railway demo if possible** (Day 9). Without it, the "run it locally" sentence
   is the weakest line in each post, and the plan's Day 24 "done when" asks for a demo link.
4. **Do not post on the same day as Show HN (Day 22) or r/laravel (Day 23).** The plan and both
   drafts already sequence them apart; three launch posts in one week from one account reads as
   a campaign, not a project.
5. **Re-check the numbers** against a green CI run: 528 tests / 2,235 assertions, 66 permissions
   in 20 groups, 5 roles, a five-table variant graph.

## LinkedIn

One post. Text below, GIF attached, link in the body.

```text
Two identity tables, one transaction per checkout, and 528 tests. Those are the parts of an e-commerce build that a CRUD tutorial skips.

I finished Sodai: an open-source storefront and admin panel in Laravel 13 — Blade, MySQL or SQLite, Spatie permissions, a queue, and a demo mode that cannot email anyone.

Four decisions I would defend:

• Customers and admins live in separate tables, not one users row with an is_admin flag. A customer session holds no row that could satisfy an admin route.

• Product variants are a five-table graph. A mug in three colours and two sizes is six SKUs, each with its own stock and price delta — and a third option needs no migration.

• Checkout commits in one transaction and queues the confirmation email after the commit, so a mail outage cannot roll back an order.

• RBAC is 66 permissions in 20 groups over 5 roles, enforced on the route and mirrored in the buttons. The mirror drifts; there are tests for that too.

What I would change: lockForUpdate() compiles to an empty string on SQLite, so the stock guard is only as strong as the production driver, and the CSP still allows 'unsafe-inline'.

Write-up, with the tradeoffs: <case study URL>
Code: github.com/yenHunter/Sodai

#laravel #php #opensource
```

Notes:

- LinkedIn cuts the feed view at roughly 200 characters. The opening sentence — two tables, one
  transaction, 528 tests — is the whole hook, so nothing important sits below the fold.
- Keep the bullets. The one-line paragraphs are what makes it readable on a phone; a wall of
  prose gets collapsed and skipped.
- Three hashtags is plenty. More reads as growth-hacking on a technical post.
- If the preview looks cluttered with both the GIF and the link, leave the GIF and move
  `Code: github.com/yenHunter/Sodai` into the first comment; the article link stays in the body.
- `docs/publishing.md` holds a second, shorter LinkedIn text for sharing the case study on its
  own. Do not post both in launch week — this is the launch post, that one is the follow-up
  share a week or two later.

## X

A five-post thread. The first post carries the card image and stands alone; the rest are the
technical detail the plan asks for. Each is inside 280 characters (counted, including spaces
and the emoji — the link in the last post counts as 23 whatever its length, so there is room).

### Post 1 — hook, attach `case-study-card.png`

```text
An e-commerce platform where the schema is the interesting part, not the CRUD.

Laravel 13 · two auth guards · a five-table variant graph · 66 permissions · 528 tests.

Open source, two commands to run it locally. 🧵
```

### Post 2 — the specific technical detail

```text
No six-column variants table. product → variant_option → variant_option_value → product_variant, plus a pivot. One mug in 3 colours × 2 sizes is 6 SKUs, each with its own stock and price delta. A third option needs no migration.
```

### Post 3 — the auth split

```text
Two identity tables, not users.is_admin: a customer session holds no row that could satisfy an admin route. 66 permissions in 20 groups over 5 roles, checked on the route and mirrored in the buttons with @admincan.
```

### Post 4 — checkout

```text
Checkout is one transaction; the confirmation mail is queued after the commit, so a mail outage cannot roll back an order. The public demo build rewrites every configured mailer to the log transport — a copy of the site cannot email anyone.
```

### Post 5 — honesty and links

```text
What I would change: lockForUpdate() compiles to an empty string on SQLite, and the CSP still allows 'unsafe-inline'. The full write-up is honest about both.

<case study URL>

Code: github.com/yenHunter/Sodai
```

Notes:

- Post 1 has no link, on purpose: a link in the first post suppresses the reach of the whole
  thread, and the card already carries the branding. Links land in post 5, where the reader has
  already decided to care.
- Reply to your own post 1 with post 2 immediately after publishing, then the rest one after
  another. A thread published in one go is fine; a thread that stalls at post 2 is not.
- If you have X Premium, the 280 limit is gone — but keep the posts this short anyway. The
  point is scannability, not length.
- Do not reuse the LinkedIn sentences here or the X sentences there. Identical copy across two
  feeds is the thing the plan's "avoid identical copy" line is warning about, and it is the
  fastest way to make one audience feel like the other's leftovers.

## After posting

- Record both URLs under [Published URLs](publishing.md#published-urls) in `docs/publishing.md`,
  next to the articles, and note which one produced traffic in the Day 29 retro.
- Answer replies for the first day on both platforms. A launch post with questions and no
  answers is worse than no post.
- Do not delete and repost if engagement is slow. Both platforms punish it, and the draft is
  not the problem at that point — the audience is.
