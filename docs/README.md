# SAYMHA Digital Platform: Phase 0 Architecture Proposal

Status: proposal for founder approval. Nothing has been built or deployed.
Date: 9 December 2026
Prepared for: the founder of SAYMHA
Companion documents: ARCHITECTURE.md, DATABASE_DESIGN.md, IMPLEMENTATION_ROADMAP.md, SECURITY.md

---

## One-page summary

**What is proposed.** One custom web application, built with Laravel (PHP) and a Filament-based administration dashboard, running on the hosting SAYMHA already owns (Domains.co.za cPanel, MariaDB). It is a modular monolith: one codebase and one database, divided into clearly separated modules (content, accounts, applications, membership, volunteering, programmes, learning, research, chapters, partnerships, events, finance, notifications, reporting). The public website, the administration dashboard and the My SAYMHA portal are three faces of that one application and share one account system and one set of records. WordPress is not used anywhere.

**Why this and not something else.** The hosting is a small shared package: one CPU core, 2 GB of memory, 20 simultaneous PHP requests, no ability to keep programs running in the background. Laravel runs well within those limits, offers mature tools for accounts, permissions, forms, queues and email, and the language and database are the ones the hosting already provides. A static site with a managed Postgres service (the route in the internal Digital Readiness Master Plan) cannot satisfy the brief's central rule, that SAYMHA staff manage everything through a dashboard without a developer. That earlier route is therefore superseded, and the table in ARCHITECTURE.md section 3 says exactly what is kept from it and what is dropped.

**What runs where.**

| Component | Where | Note |
|---|---|---|
| Public site, dashboard, My SAYMHA, database, files | Existing cPanel hosting | Public pages are cached so the site stays fast on a weak server. |
| Email delivery | An external email service | Shared hosting is not a dependable sender. Provider to be chosen with a processor check. |
| Payment processing | An external South African payment provider | Card details never touch SAYMHA. Hosted checkout only. |
| Off-site backups | A second location, encrypted | In addition to the host's daily backups. |
| Moodle, Nextcloud, LimeSurvey, Umami and similar | Not on this hosting | Not needed at launch. If ever adopted, they go on a separate small server. |

**What it costs to run.** The hosting is advertised from R109 a month. The recurring extras are modest: email delivery, an off-site backup, and payment fees that are a percentage of money received. A realistic range is R150 to R900 a month before any VPS, and a VPS is only needed if the triggers in ARCHITECTURE.md section 13 are met. The real cost is build and maintenance effort: roughly 55 to 75 person-weeks of development across phases 1 to 4 for one experienced developer, then two to four days a month of upkeep. These are estimates, with a margin of about 40 percent. Detail is in IMPLEMENTATION_ROADMAP.md.

**What the first release delivers.** Phase 1: the public website, the CMS, the media library, accounts, roles and permissions, the administration dashboard foundation, the help-now page, and an audit log. Membership, volunteering and the application engine follow in phase 2. Learning and research follow in phase 3. Chapters, partnerships, events, finance, Sponsor a Child and payments follow in phase 4. Each phase is tested and reviewed before the next begins.

---

## The decisions that genuinely need you

Everything else in these documents has a sensible default and I will proceed on it. These six need your word.

| # | Decision | My recommendation | If you disagree |
|---|---|---|---|
| 1 | **Approve the stack and the hosting plan.** Laravel 13, Filament, MariaDB, on the existing cPanel hosting, as a modular monolith. | Approve. Phase 1 starts with a short host check (PHP 8.3 must be selectable, SSH and cron must work). | If the host cannot run PHP 8.3, the fallback is a small VPS from the start, which changes the cost table. |
| 2 | **Learning: build a lean course module inside the platform first, and treat Moodle as a later option on its own server.** | Approve. Eight short courses do not need a second system with its own accounts, grades and certificates. | Choosing Moodle from day one means a VPS, single sign-on work, and a rule that Moodle owns all learning records. |
| 3 | **No logins for people under 18 in the first release.** A youth member, as the Constitution defines the category, is a record kept by an adult with guardian consent, not an account. | Approve. This matches the Digital Readiness Plan and the safeguarding policy. | Under-18 accounts need guardian-linked consent flows, extra moderation and a privacy impact check before launch. |
| 4 | **Safeguarding case content stays out of the platform.** The platform may hold only a reference number pointing to the Safeguarding Lead's separate records. | Approve. A shared hosting database is the wrong place for disclosures about children. | A restricted store can be built later, but on separate infrastructure and only after an independent security review. |
| 5 | **Sponsor a Child waits for phase 4, and nothing is built until you define what a contribution actually funds.** | Approve. It is the highest-risk feature and the brief asks it to explain use of funds accurately. | Earlier delivery means a simple "express interest" form only, with no payments and no records about children. |
| 6 | **Name the person who will maintain the platform after launch**, and a deputy. | Needed before phase 2. The Digital Readiness Plan raised the same decision (its decision 10). | Without a named maintainer, security updates will lapse. The honest alternative is to limit scope to phase 1. |

I also need three small things from you, none of them decisions: confirmation that I may ask Domains.co.za support (or you may run the check script in ARCHITECTURE.md Appendix A) about PHP 8.3, cron and SSH; a staging subdomain such as staging.saymha.org.za when we reach phase 1; and a reply to the clarification questions in ARCHITECTURE.md section 14 when you have time. None of them blocks approval.

---

## What was and was not done in Phase 0

Done: the full brief was read; the existing project material (brand system, the 22 policy documents, the Digital Readiness Master Plan) was reviewed and reconciled; the hosting was assessed from the provider's published specification; the Laravel, Filament and Moodle requirements were checked against current sources; the architecture, database design, roadmap and security design were written.

Not done, deliberately: no application code, no deployment, no change to the live website, no contact with the hosting provider, no account opened with any external service, no payment provider chosen by me (you have since chosen Paystack). Nothing here claims a compliance certification. Where a fact could not be verified, the document says so.

Not verified, and flagged where it matters: whether the specific hosting account allows PHP 8.3 or later; the exact minimum cron interval; outbound connection limits; the renewal price of the hosting; the current fee schedules of South African payment providers (the figures found came from third-party comparison sites, not from the providers); the data location terms of any email or backup provider.

## Where things live

- Proposal documents: `/mnt/project-files/saymha-platform/`
- Combined readable version: `SAYMHA-Platform-Phase-0-Architecture-Proposal.pdf` in the same folder
- Brand system used for design decisions: `/mnt/project-files/knowledge/brand/SAYMHA-brand-system.md`
- Policies this design implements: documents 07, 08, 10, 20, 21 and 22 in `/mnt/project-files/saymha-documents/`
- The internal plan this proposal reconciles with: `/mnt/project-files/saymha-documents/digital-readiness/`
