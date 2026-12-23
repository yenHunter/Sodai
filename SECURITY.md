# Security policy

Sodai is a portfolio project maintained by one person. There is no tagged release yet: fixes
land on `main`, and `main` is the only supported branch. Local, Docker and demo deployments are
supported on a best-effort basis only.

## Reporting a vulnerability

**Do not open a public issue for a security problem.** A public issue is a working exploit for
everyone who reads it before a fix exists, and this repository has no paid triage behind it.

Use GitHub's private reporting instead: the **Security** tab → **Report a vulnerability**. That
opens a private advisory that only you and the maintainer can see. If the button is not there
yet, open a normal issue that says only *"I have a security report — please enable private
reporting or give me a private channel"*, with no details, affected URL or reproduction steps in
it, and wait for a reply.

A useful report contains:

- the commit or branch you tested, and how the app was running (`composer run dev`, the Docker
  demo image, or a deployed instance)
- the affected route, role and guard — guest, `customer`, or `admin`
- step-by-step reproduction, and what an attacker actually gains from it
- whether it is reachable in a production configuration or only in the demo build
- a suggested fix, if you have one
- how you would like to be credited, or that you would rather not be

Do not include real customer data, other people's accounts, or a working exploit against a live
deployment.

## What to expect

- I aim to acknowledge a report within about a week. This is unpaid work, so there is no SLA, no
  bounty and no guaranteed fix window.
- If the report is valid, the fix ships with a regression test in the same change, and you get
  credit in the advisory and the pull request unless you ask otherwise.
- Coordinated disclosure: I will tell you when a fix is out, and ask for around 90 days before a
  public write-up — or sooner if a fix has already been released.

## In scope

- Authentication or authorization bypass, including anything that lets a customer session reach
  an admin route (the two guards, `auth.admin`, `permission:` middleware, `@admincan`)
- Reading or changing another customer's orders, addresses, reviews, cart or wishlist
- An admin route or action without its permission check
- Stored or reflected XSS — including through sanitized CMS/product HTML, SVG uploads, or the
  variant matrix JSON embedded in the product page
- SQL injection, CSRF on a state-changing route, unsafe file-upload handling
- Exposure of secrets (mail, captcha, `APP_KEY`), session identifiers or password-reset tokens
- Anything that lets the public demo send mail, write outside its volume, or escape `DEMO_MODE`

## Not a vulnerability here

- **The demo logins in the README and `demo:seed`, and demo mode's log-only mail transport.**
  Both are intentional, and the seeders refuse to run in production.
- **The accepted gaps recorded in [`.github/security.md`](.github/security.md):** the CSP still
  allows `'unsafe-inline'` because of the bundled themes, trusted proxies are not configured, the
  `pdfjs-dist` and `sharp` advisories are accepted with reasons, reCAPTCHA fails open when Google
  is unreachable, and the admin typeahead endpoints are deliberately unthrottled. A report about
  one of these is still welcome, but it is already known.
- Cash on delivery only; there is no payment gateway, no API and therefore no webhook surface.
- Rate-limit or user-enumeration findings on endpoints that are already throttled, with no
  practical impact.
- Automated scanner output with no reproduction, and findings that need a compromised browser,
  a malicious administrator, or physical access.

## Testing safely

Test against your own copy, not someone else's deployment. Do not run denial-of-service tests, do
not attempt social engineering, and do not access, modify or retain data that is not yours. Give
a reasonable amount of time to fix an issue before disclosing it. Good-faith research that
follows this policy will not be pursued.

The current security posture — every control with the evidence for it — is in
[`.github/security.md`](.github/security.md). That file, not this one, is where the known
accepted gaps are tracked.
