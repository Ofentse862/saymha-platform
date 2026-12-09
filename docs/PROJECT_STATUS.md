# SAYMHA Platform: Project Status

Last updated: 9 December 2026

## Where the project stands
- Phase 0 (architecture) approved. Design boards (154 static pages, PDF of 34 key boards) built and revised; the authentication and access-model boards are complete.
- Phase 1 started. A Laravel 13.46 application skeleton installs and boots in the development container (PHP 8.3.6, Composer available). Source is at `saymha-platform/app` (no vendor folder; run `composer install`).

## Completed
- Architecture, database design, security, roadmap (Phase 0 set, in `saymha-platform/`).
- Design boards, access-control matrix, journeys A to F (all pass in Playwright against the static boards).
- Research reading list seed (14 peer-reviewed South African youth mental health papers, DOI metadata only): `seed/research-reading-list.json`.

- Identity foundation: migration for users (names, mobile, Google id, status), roles, role_user, relationships (membership, volunteer, researcher) and audit_logs; models; test proving a new account holds no relationship or role (3 tests pass).
- Authentication (email): registration (no role or relationship granted), login with remember me and rate limiting (5 attempts), logout, email verification with signed links, password reset with identical responses for known and unknown addresses, and safe return-to-page (open-redirect guard). Plain unstyled views only. Google sign-in (Socialite) with the linking policy in GoogleController: link only to a verified local account, refuse unverified ones, require terms before creating a new account; tested with a mocked Google driver. 20 automated tests pass (73 assertions). Auth screens now use the approved split-layout design (styles, fonts and logo copied into app/public; verified rendering in a browser).
- Public site: 40 approved pages (home, about, pillars, programmes, courses, learning, research, participation, membership, volunteering, chapters, partnerships, sponsor, get help, contact) ported to Blade with the four-dropdown header and footer. Static content for now (not yet CMS-editable). Photo files still missing (404 falls back to green).
- Application engine (configurable in config/applications.php): membership (7 sections) and volunteer applications with save and return later, review step, submission reference, PDF upload kept private, withdraw, status history; reviewer queue with per-kind permissions, start review, request information, approve, decline (reason required), internal notes hidden from applicants; approval creates only the matching relationship; email and in-app notifications (mail uses the log driver in development). 33 automated tests pass.
- My SAYMHA shell: dashboard tiles by relationship, My Applications. Other modules not yet built.
- Learning: 8-course catalogue seeded (fees and hours as approved, fees editable by learning admins), enrolment with return-to-course after sign-in, free courses activate at once, paid courses wait with a pending payment record, assessment result recording issues certificates only at or above the passing mark, public certificate verification at /verify/{reference}. Volunteer approval puts the volunteer in onboarding and enrols them in the induction course; they become active only after passing it.
- Research submissions use the application engine with research editors as reviewers (acceptance grants no relationship). My SAYMHA modules: profile, notifications, settings (password change, sign out other devices), membership, volunteering, research. 45 automated tests pass.
- Payments: Paystack integration (initialise in cents, callback and signed webhook, amount and currency confirmed with Paystack before anything is marked paid, idempotent). Inactive until keys are set; tested with faked HTTP only, never against live Paystack. Sponsor a Child form uses amounts configured by the super administrator (default R50 to R1,000 plus Other); no payment is ever created as successful by the app.
- Public enquiries (contact, partnership) without an account, with validation, throttle and honeypot; admin queue. Research Library served from the database, seeded with 14 external peer-reviewed South African youth mental health papers (title, authors, DOI link; clearly labelled as not SAYMHA publications; publication years and journals not recorded because they were not verified).
- Administration: overview from real counts, applications queue per kind, learning (fees, results), enquiries, users and roles (super administrator only, audited), account suspension, settings, audit log. First super administrator is made with `php artisan saymha:grant-role email` (verified account required; no default credentials). 61 automated tests pass.
- Records: programmes, chapters, partners and events managed in admin through one configurable record type (published records only appear publicly; public Events page lists only published events, and says nothing is scheduled when there are none). Finance listing (payments, super administrator). Staff second factor (TOTP, RFC 6238 vector tested; secret encrypted; required for the admin area; switched off only in tests). Nightly backup command with retention, scheduled at 02:00. 73 automated tests pass (453 assertions). A bug found by a test and fixed: donor name and email were not being saved.

## Outstanding (next in order)
1. Public pages are static Blade copies of the boards: page text and course fees on public pages are not yet editable in the CMS (fees in the database are used for enrolment and payment, but the public course pages still show the approved static fees). Public chapter directory and programme listings from records are not yet wired into those pages.
2. Real Google sign-in and real Paystack need SAYMHA's credentials; neither has been exercised against the live services.
3. Real email delivery (host SMTP) and editable email templates; notifications currently use Laravel's default templates.
4. Moodle bridge design document; monitoring and outcome reports beyond the overview counts; Opportunities Hub; chapter establishment application; photographs; accessibility audit; mobile pass on the Blade views; load and security testing; deployment to staging (needs host access).
5. Host verification (PHP 8.3 and extensions, cron, SSH, process limits).

## Paystack test-mode run (9 Dec 2026)
- Against the live Paystack test API: initialise (R450, ZAR, cents) returned a checkout URL; verify of an unpaid transaction returned abandoned; a test-card charge succeeded; the app settled a payment from pending to paid and activated the enrolment; a recorded amount that differed from Paystack's left the payment pending; settling twice was idempotent; webhook signature check accepted the correct HMAC and rejected a wrong one (unit and live-key HMAC).
- Bug found and fixed: Paystack reports abandoned for any transaction not yet paid, and the app marked such payments failed, which blocked a retry. Abandoned now stays pending.
- Not tested: the hosted checkout page (checkout.paystack.com is not reachable from the build environment), a real webhook delivery from Paystack to a public URL, and live (non-test) keys.
- Public course fees now read from the database (Course::feeLabel and related helpers); photographs and credits are in public/photos (CREDITS.md). Fourteen photo slots remain without a file.

## Decisions settled by the founder (9 Dec 2026)
- The master brief is superseded by the earlier discussion where they differ.
- Header: the four dropdown groups plus Membership, Get help, Log in and Sign up, as approved in the boards.
- Payments: Paystack, built in phase 4 (the founder already has an account). Keys are supplied by SAYMHA and never placed in code.
- Membership categories: Professional, Student and Early-Career, Associate. The constitution will be amended to match.

## Known problems
- Host capabilities (PHP version, cron, SSH, entry processes) are unverified; no cPanel access has been given.
- Composer downloads through this container's proxy are slow; installs take several minutes.

## Testing results
- Static boards: link check 0 broken; journeys A to F 0 failures.
- Application: framework boots (`php artisan --version`). No application tests yet.

## Next development task
Make public pages data-driven (editable page sections, course fees from the database, chapter and programme listings), then host verification and staging deployment when access is available.
