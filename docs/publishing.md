# Publishing and cross-posting the case study

The draft is [`case-study.md`](case-study.md). This file is the checklist and the copy for
each destination, so what goes out matches what is in the repository.

The cover card is generated: `npm run card` re-renders
[`screenshots/case-study-card.png`](screenshots/case-study-card.png) with the current test,
permission and variant counts (tests from the README badge, permissions and variants from
the seeders). Override one with `npm run card -- --tests 492`.

## Publish after PR #47 merges

The drafts cross-link each other with `blob/main/` URLs — the case study to
`docs/case-study.md` and the variant article, the articles back to the case study and
between themselves. Those files only exist on `feature/week3-content` until the Week 3 PR
merges, so on `main` today they answer 404. Publishing before the merge would ship dead
links in the body of every article. The `raw.githubusercontent.com/.../main/` images
(`storefront-home.png`, `demo.gif`) are on `main` and resolve now.

## Canonical destination

Publish on **Dev.to** first and treat that URL as canonical. Every other copy — Hashnode,
LinkedIn's article link — points at it, so search engines credit one page instead of three.

## Dev.to

1. **Create post** and paste the body of [`case-study.md`](case-study.md), starting at the
   `#` title. The images are absolute `raw.githubusercontent.com` URLs, so they resolve
   without uploading anything.
2. Fill in the fields:

   | Field | Value |
   |---|---|
   | Title | Building Sodai: an e-commerce platform where the boring parts are the interesting ones |
   | Description | Two auth guards, a five-table variant graph, checkout in one transaction, and the 500 tests that pin it down — a Laravel e-commerce case study, including the tradeoffs I would change. |
   | Tags | `laravel`, `php`, `webdev`, `opensource` |
   | Cover image | upload `docs/screenshots/case-study-card.png` |
   | Canonical URL | leave empty (this is the original), unless publishing elsewhere first |

3. Publish, then record the URL under [Published URLs](#published-urls). Dev.to derives the
   slug from the title, so the URL looks like
   `https://dev.to/<your-handle>/building-sodai-an-e-commerce-platform-where-the-boring-parts-are-the-interesting-ones-<hash>`.
4. Check the rendered post: the two screenshots and the GIF load, and the `#try-it` link
   jumps within the page.

## Hashnode (optional cross-post)

Same body. Settings → **Original article URL**: the Dev.to URL from above. That is what
makes the Dev.to copy canonical. Cover image as above.

## LinkedIn

One post, with the card image attached:

- **Image:** `docs/screenshots/case-study-card.png` (1200×627, the same file used as the
  cover)
- **Text:**

```text
I wrote up how Sodai is built — the parts of an e-commerce app that a CRUD tutorial skips.

Two identity tables instead of users.is_admin, so a customer session has no row that could satisfy an admin route.
A five-table variant graph, so one mug in three colours and two sizes has its own SKU and stock per combination.
Checkout in a single transaction, with the confirmation email queued after the commit — a mail outage cannot roll back an order.
500 tests that pin the rules down, and a demo mode that rewrites every configured mailer so a public copy cannot email anyone.

The article also says what I would change: lockForUpdate() compiles to an empty string on SQLite, and the CSP still allows 'unsafe-inline'.

Article: <paste the Dev.to URL>
Code: github.com/yenHunter/Sodai
```

LinkedIn truncates around 200 characters before "see more", so the first two lines have to
carry the hook. Avoid posting the same text on LinkedIn and on Dev.to's social card.

## After publishing

- Record the URL below and set it as the canonical URL anywhere else the post appears.
- Add the link to the repository: the README's documentation index already points at the
  draft, and the plan's Day 16 entry records where it went live.
- Reply to comments for the first day. The point of publishing is the feedback, not the
  impressions.

## Published URLs

| Destination | URL | Date |
|---|---|---|
| Dev.to (canonical) | _not published yet — needs the account owner_ | — |
| Hashnode (cross-post) | — | — |
| LinkedIn | — | — |
