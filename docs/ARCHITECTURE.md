# SAYMHA Digital Platform: Architecture

Version: Phase 0 proposal, 9 December 2026. Status: awaiting founder approval. Read README.md first for the one-page summary and the six decisions.

Contents

1. Scope and method
2. Environment assessment
3. Reconciliation with the Digital Readiness Master Plan
4. Technology evaluation and recommended stack
5. System architecture
6. Administration dashboard architecture
7. Public website architecture
8. Accounts, relationships and permissions
9. Application engine and workflows
10. Hosting compatibility assessment
11. Specialist systems: Moodle, CiviCRM and the rest
12. External services and integrations
13. Complexity, operating costs and scaling triggers
14. Assumptions in the brief that need clarification
15. Architecture decisions at a glance
Appendix A. Host verification checklist
Appendix B. Design direction for the three surfaces

---

## 1. Scope and method

This document answers the twelve Phase 0 deliverables in the master instruction. Where a section number below maps to a deliverable, it is noted in the right-hand column.

| Deliverable | Where |
|---|---|
| 1 Environment assessment | section 2 |
| 2 Recommended stack | section 4 |
| 3 System architecture | section 5 |
| 4 Database and ER design | DATABASE_DESIGN.md |
| 5 Administration dashboard architecture | section 6 |
| 6 Public website architecture | section 7 |
| 7 Accounts and permissions | section 8 (data in DATABASE_DESIGN.md) |
| 8 Hosting compatibility | section 10 |
| 9 External services | section 12 |
| 10 Security and privacy | SECURITY.md |
| 11 Phases and dependencies | IMPLEMENTATION_ROADMAP.md |
| 12 Complexity and costs | section 13 and IMPLEMENTATION_ROADMAP.md |
| Assumptions needing clarification | section 14 |

Method. The brief was read in full. The project folder, the brand system, the 22-document policy suite and the internal Digital Readiness Master Plan were reviewed. The hosting specification was taken from the provider's published pages. Version and requirement claims for Laravel, Filament and Moodle were checked against current sources on 9 December 2026. Anything not verified is marked **unverified**.

Principles applied throughout, taken from the brief: administrative independence; one account system; one authoritative record per kind of fact; configurable workflows; security and safeguarding by design; no unnecessary complexity; human control of approval decisions; data that SAYMHA can export and move.

---

## 2. Environment assessment

### 2.1 The project directory

| Item | Finding |
|---|---|
| Existing application code | None. There is no repository, no composer or npm manifest, no framework, no configuration. The platform starts from an empty codebase. |
| Existing deployment | None found in the project. The live website, if any, was not inspected and is not touched. |
| Existing database | None found. |
| Existing material that constrains the build | The brand system (colours, type, logo rules), the 22-document policy suite, and the Digital Readiness Master Plan (267 tasks, appendices on roles and data model). All were read and are reconciled in section 3. |
| Files that must not be overwritten | Everything under `/mnt/project-files/saymha-documents/` and `/mnt/project-files/knowledge/`. New work goes in `/mnt/project-files/saymha-platform/`. |

### 2.2 Development tools available to me

PHP 8.3.6, Composer, Node 22, Python 3 and a headless Chromium are available in my working environment. These are for development and testing only. They say nothing about the production host, which I cannot reach.

### 2.3 The production hosting

Source: Domains.co.za's published specification for its entry shared package, read on 9 December 2026. The figures match the brief exactly (25 GB, ten databases, one core, 2 GB), so the package is almost certainly the Basic plan.

| Resource | Published figure | What it means for this build |
|---|---|---|
| Storage | 25 GB NVMe | Ample for the first years. Media and documents are the main consumer. |
| Inodes (file count) | 300,000 | **A real constraint.** Every file and every email counts. A Laravel install with Filament is roughly 20,000 to 30,000 files. Image derivatives, mail and backups multiply this. The media library must limit derivatives and the team must watch the count. |
| MySQL databases | 10 | Sufficient. Planned use is four: production core, production audit, staging core, staging audit. |
| Database server | MariaDB 11.4 | Modern. Supports InnoDB, transactions, foreign keys, JSON columns, utf8mb4 and full-text search. It has no row-level security, so access rules live in the application (section 8 and SECURITY.md). |
| CPU and memory | 1 core, 2 GB | Enough for a cached public site and a small administration team. Not enough for a learning management system alongside the application. |
| Concurrent PHP requests | 20 "entry processes" | The tightest limit. Twenty requests in flight at once; further requests queue or fail. Public pages must be served from cache so that visitors rarely reach PHP. Administration screens must not poll. |
| Total processes | 100 | Adequate. Rules out any design that spawns many workers. |
| Disk IO | 1,024 IOPS, 128 MB/s | Adequate. Backup and import jobs must run off-peak. |
| PHP | "PHP 8.2+" with a version selector | **Unverified whether 8.3 or later is selectable on this account.** Laravel 13 needs PHP 8.3 (section 4.2). This is the first thing to check. |
| Web server | LiteSpeed | Fast static and cached delivery. Honours `.htaccess`. |
| Shell | SSH and SFTP, Git, cron | Confirmed in the brief and on the provider's page. The minimum cron interval is **unverified**. Persistent background programs are not available, so queues run from cron. |
| Isolation and protection | CloudLinux-style isolation (CageFS), Imunify360, Monarx, web application firewall | Good baseline. It also means the account cannot install system software. |
| Backups | Daily off-site (Acronis, per the provider) | Useful as a second line. Retention length, restore time and who performs the restore are **unverified**. The platform still keeps its own encrypted backups (SECURITY.md). |
| Data location | The provider states it hosts in Teraco, Johannesburg | Keeps personal data in South Africa, which simplifies POPIA section 72 on transfers abroad. Confirm in the hosting terms. |
| SSL | Free | Provided. |
| Price | Advertised from R109 a month | Renewal pricing is **unverified**. |

### 2.4 What this hosting can and cannot do

It can run: a Laravel application with a database, scheduled jobs from cron, queued jobs processed in short bursts from cron, file storage, full-page caching, a content management system, an administration dashboard for a handful of staff, and a portal for a few thousand registered users.

It cannot run, or should not be asked to run: a learning management system such as Moodle beside the application; any program that must stay running (queue daemons, websocket servers, search engines, Node services); heavy report generation during working hours; anything that needs system packages the account cannot install (antivirus daemons, image tools beyond what PHP ships with).

---

## 3. Reconciliation with the Digital Readiness Master Plan

The internal plan (9 December 2026) recommended a static public site plus a managed PostgreSQL portal in a South African cloud region. That recommendation was made before the hosting and the full brief were known. The brief now fixes three things the plan did not know: SAYMHA owns cPanel hosting, the CMS and dashboard are first-class products, and staff must run the organisation without developer help. **This proposal supersedes the plan's technology route (its workstream F, option 3, and decision 1).** It keeps nearly everything else.

### 3.1 What is superseded, and why

| Plan position | Position here | Reason |
|---|---|---|
| Static public site built from Markdown, edited by pull request | Server-rendered pages with a database-backed CMS, cached as files | The brief requires non-technical staff to create, preview, schedule and publish pages without touching code. A pull-request workflow does not meet that. Caching restores most of the speed and low attack surface the plan wanted. |
| Managed PostgreSQL with row-level security | MariaDB on the existing hosting, with access rules enforced in the application and tested | Managed Postgres adds a second vendor, a second bill and a hosting move for a small organisation. The cost of this choice is real: row-level security is a stronger defence than application checks because a coding mistake cannot bypass it. The mitigations are a policy test for every role against every resource, a separate append-only audit database, no safeguarding content in the platform, and an independent security review before wider release (plan decision 11). |
| Portal on a separate subdomain, back end hidden | Same, as route groups of one application: `saymha.org.za` (public), `my.saymha.org.za` (portal), `admin.saymha.org.za` (administration) | Gives cookie isolation and separate session rules without three codebases. The public site sets no cookies at all. |
| "Interim" adult-only intake form before the portal | Retained as a fallback only | If phase 2 slips, an adult-only form with no special personal information is still acceptable, as the plan says. |

### 3.2 What is kept, unchanged

- No accounts for under-18s in the first release (plan decision 2). Learners are represented by minimal records entered by authorised adults after guardian consent.
- Guardian consent is recorded before any learner record exists. Consent is its own record: who, for what purpose, under which form version, by what method, when withdrawn.
- Minimum fields for learners. No special personal information collected through the website. No free-text from learners online. No marketing to children. No tracking tools on youth pages.
- Safeguarding concerns and disclosures never sit in the general database. Only a reference pointer, if the Safeguarding Lead agrees.
- Every table carries a retention class from document 22; flagged records are reviewed on a schedule.
- An append-only audit log for sign-ins, role changes, exports, reads of sensitive records and deletions.
- The role outline in plan Appendix B and the entity outline in Appendix C are the starting point for the permission matrix and schema (DATABASE_DESIGN.md section 10 maps each entity).
- The crisis banner and Help now specification (plan Appendix E): present on every page including errors, works without scripts, quick-exit button, entries verified by a named person and flagged after six months, offline-cached.
- Small-number suppression in reports so that individuals cannot be identified.
- The staged release (staff and adult volunteers first) and the portal gate before any real personal data enters (plan H15).
- Founder rules: legal registrations out of scope; no invented contact details or numbers; crisis numbers are entered only after verification.

### 3.3 Two corrections the brief forces on the plan

1. The plan treated youth members as learners without accounts. The Constitution (document 02) defines **youth member** as a membership category: a person under 18 with guardian consent and Board agreement. The platform therefore holds a *membership record* for a youth member, kept and managed by an adult, with no login.
2. The plan placed the learner roster inside programme sessions only. The brief adds learning, events and research, which also touch young people. The same "no account, adult-held minimal record, guardian consent first" rule is applied to all of them.

---

## 4. Technology evaluation and recommended stack

### 4.1 Options considered

| Option | Hosting fit | Security and maintainability | Delivers the dashboard and CMS | Verdict |
|---|---|---|---|---|
| **A. Laravel with Filament** (PHP, MariaDB, Blade and Livewire) | Native. PHP and MariaDB are what cPanel provides. | Mature framework with built-in protections (CSRF, escaping, hashing, rate limiting, validation, queues, policies). Large pool of PHP developers in South Africa. Annual major release with two years of security fixes. | Filament supplies tables, forms, filters, actions and relation management, so the dashboard is a configuration of well-tested parts rather than a hand-built interface. | **Recommended** |
| B. Symfony with a bundle such as EasyAdmin | Native. | Excellent engineering. Fewer ready-made parts, so more bespoke code. | Slower to reach the same dashboard. | Sound, but slower for this team size. |
| C. Node and Next.js with managed Postgres (the earlier chat-level idea) | Poor. Needs a Node runtime and a persistent process; cPanel support for that is not confirmed on this package. A managed database adds a vendor and a bill. | Fine in principle. Heavy dependency tree to patch. | No admin framework of equal maturity. Would be custom. | Superseded by the real constraints. |
| D. Django (Python) | Weak on shared cPanel. | Strong framework and a good built-in admin. | The built-in admin is basic for this brief. | Rejected on hosting. |
| E. A PHP flat-file or headless CMS plus custom modules (Statamic, Craft, October) | Native. | Craft is commercial. Statamic is partly commercial. The CMS part is good, the organisational modules would be custom anyway. | Splits the content store from the organisational records, creating two systems to secure and two editing experiences. | Rejected. Competes with the one-source-of-truth principle. |
| F. WordPress | Native. | Large plugin attack surface. | Excluded by instruction. | Excluded. |

### 4.2 Recommended stack

| Layer | Choice | Version and licence | Why |
|---|---|---|---|
| Language | PHP | 8.3 or later | Required by Laravel 13. 8.3 is the minimum. |
| Framework | Laravel | 13.x. Released 17 March 2026; bug fixes to Q3 2027; security fixes to 17 March 2028. MIT. | Laravel 12 is already security-only and ends 24 February 2027, so starting on it would force an upgrade within months. Start on 13. |
| Administration UI | Filament | 5.x (latest seen: 5.12.4, 1 December 2026). MIT. | Delivers 80 percent of the dashboard from configuration. Kept strictly as the interface layer (section 6.3) so that a change in Filament does not touch the business rules. |
| Interactive pieces | Livewire and Alpine.js | Bundled with Filament. MIT. | Server-driven interactivity with very little JavaScript, which helps accessibility, low-data use and cheap phones. |
| Public and portal templates | Laravel Blade, Tailwind CSS 4 | MIT | Server-rendered HTML that works without scripts. Styling tokens come from the brand system. |
| Front-end build | Vite, run in continuous integration, not on the server | MIT | The host never needs Node. Built files are shipped in the release. |
| Database | MariaDB 11.4 (as provided), InnoDB, utf8mb4 | GPL, provided by the host | Transactions, foreign keys, JSON, full-text search. |
| Authentication | Laravel's own session authentication, with email verification, optional and then enforced two-factor (TOTP) for staff, Argon2id hashing where PHP supports it (otherwise bcrypt) | In framework | No third-party identity vendor, no data leaves the country. |
| Authorisation | A small purpose-built permission layer on Laravel policies (section 8) | Own code | Needs scoped, time-limited role assignments that off-the-shelf packages handle awkwardly. |
| Content | Block-based pages stored as validated JSON, rich text through Filament's editor, revisions in the database | Own code on Filament fields | Editors get structure without raw HTML. |
| Media | Own media module on Laravel's filesystem, with image resizing by PHP's GD or Imagick | Own code | The commonly used media package can be added, but its table design is heavy for the inode limit. Decide when building. |
| Queues and scheduling | Laravel's database queue and scheduler, driven by cron | In framework | No daemons available. See section 10.2. |
| Search | MariaDB full-text search | Provided | Enough for programme directories and the research library at this scale. |
| Testing | Pest (on PHPUnit), architecture tests, Playwright with axe-core for accessibility | MIT | Tests are written with each feature (section 5.5). |
| Source control and CI | Git, GitHub, GitHub Actions | | Tests and the asset build run on every change. Deployment is a separate approved step. |

Dependencies are kept few and each is reviewed before adoption (maintained, MIT or similar, no abandoned owner). A dependency list with licences ships with phase 1.

### 4.3 Evaluation against the brief's criteria

| Criterion | How the recommendation performs |
|---|---|
| Performance | Cached public pages are served as files by LiteSpeed. Dynamic work (portal, dashboard) is light. Expected to be comfortable within the 20-request limit for the sizes assumed in section 13. |
| Security | Framework protections plus the measures in SECURITY.md. The main weakness is the absence of database row-level security, mitigated as described in section 3.1. |
| Maintainability | One language, one framework, conventional layout, modules with enforced boundaries, documented decisions. Another PHP developer can take over. |
| Scalability | Scales vertically on the same code by moving to a VPS. Modules can later be split out if one outgrows the monolith. |
| Hosting compatibility | Native, subject to the PHP 8.3 check. |
| Development complexity | Moderate. The largest custom parts are the application engine and permissions, not the screens. |
| Open-source licensing | Laravel, Filament, Livewire, Alpine, Tailwind, Pest are MIT. MariaDB is GPL as a service. No licence fees. |
| Long-term cost | No licence cost. Cost is developer time. |
| Database reliability | InnoDB with transactions and foreign keys. Backups in two places. |
| Integration capability | Laravel has first-class HTTP, webhooks, queues and an API layer. Payment, email and a future Moodle all connect through adapters (section 12). |

---

## 5. System architecture

### 5.1 The shape

```mermaid
flowchart TB
  subgraph Surfaces["Three surfaces, one application"]
    PUB["Public website<br/>saymha.org.za<br/>cached pages, no cookies"]
    POR["My SAYMHA portal<br/>my.saymha.org.za<br/>signed-in users"]
    ADM["Administration dashboard<br/>admin.saymha.org.za<br/>staff, two-factor required"]
  end
  CORE["SAYMHA Core: Laravel modular monolith<br/>Identity and access, Content and media, Application engine<br/>Membership, volunteering, programmes, chapters, partnerships, events<br/>Learning and certificates, Research and publications<br/>Finance and payments, Notifications, Reporting, Audit"]
  DB[("MariaDB<br/>core database")]
  ADB[("MariaDB<br/>audit database<br/>insert-only user")]
  FS[["Private and public files"]]
  PUB --> CORE
  POR --> CORE
  ADM --> CORE
  CORE --> DB
  CORE -->|"audit events, insert only"| ADB
  CORE --> FS
  CORE -. "email API" .-> EML["Email service"]
  CORE -. "hosted checkout and webhooks" .-> PAY["Payment provider"]
  CORE -. "encrypted copy" .-> BAK["Off-site backup"]
```

One codebase, one deployment, three faces. Requests to each hostname are routed to a different group of routes with different middleware (session scope, two-factor requirement, rate limits, cache behaviour).

### 5.2 Modules and boundaries

The code is divided into modules under `app/Modules/`. Each module owns its models, migrations, actions (business operations), policies, events, Filament resources and tests. The rules:

1. A module changes its own tables only. Another module asks through a public action or reacts to an event. For example, an approved volunteer application raises `ApplicationApproved`; the Volunteering module listens and creates the volunteer record. Applications never writes to the volunteers table.
2. Business rules live in actions, not in controllers, Filament screens or models. A Filament screen calls the same action that an API route or an import would call.
3. Architecture tests in the continuous integration run fail the build if a module reaches into another's internals.
4. Every record type has exactly one owning module, listed below. That is the "one authoritative record" rule made enforceable.

| Module | Owns (authoritative for) |
|---|---|
| Identity | Accounts, sign-in, two-factor, sessions, profiles, consents, roles and assignments |
| Content | Pages, blocks, navigation, news, announcements, homepage sections, redirects, SEO metadata |
| Media | Files, documents, consent links for images, storage rules |
| Applications | Form definitions, applications, workflow stages, reviews, decisions |
| Membership | Membership categories and member records |
| Volunteering | Volunteer records, onboarding steps, placements, service hours |
| Programmes | Programmes, activities, milestones, indicators, participant records, budgets |
| Learning | Courses, lessons, assessments, enrolments, progress, certificates, verification |
| Research | Research library items, submissions, editorial rounds, publications, series |
| Chapters | Chapters, representatives, chapter meetings and reports |
| Partnerships | Institutions, contacts, agreements, enquiries, joint activities |
| Events | Events, registrations, attendance |
| Finance | Payments, donations, sponsorships, receipts, refunds, expenditure |
| Notifications | Templates, preferences, in-app messages, delivery log |
| Reporting | Saved report definitions and exports (reads from others, owns no source records) |
| Audit | The append-only audit log |
| Settings | Site and system settings, feature flags, the help directory |

Cross-cutting concerns (consent, retention class, audit, notification) are services every module uses through a narrow interface.

### 5.3 Request and publishing flow

Public visitors. A published page is rendered once, written to a cache file, and served directly by LiteSpeed on later requests with no PHP involved. Publishing, editing or unpublishing a page, changing navigation or changing a homepage section clears only the affected files. Pages that must be live (search results, forms, anything with a signed-in user) skip the cache. The public pages set no cookies, so they remain cacheable; a session starts only when someone signs in or opens a form.

Signed-in users and staff. Normal dynamic requests, with database sessions, rate limits and policy checks on every action.

Background work. A cron job runs the Laravel scheduler every minute. The scheduler dispatches due jobs (scheduled publication, notification digests, retention flags, report builds, backup) and runs the queue worker in a burst that stops when the queue is empty. Email sending, certificate generation and exports never run inside a web request.

### 5.4 Environments and deployment

| Environment | Where | Data | Access |
|---|---|---|---|
| Local | Developer machine | Synthetic only | Developer |
| Staging | `staging.saymha.org.za` on the same host, separate database and files | Synthetic only. No real personal data, ever. | Password-protected, not indexed |
| Production | `saymha.org.za` and subdomains | Real | Staff and users |

Deployment procedure (to be approved before first use): continuous integration builds a release (dependencies installed without development packages, assets compiled, tests passed) and uploads it over SSH to a new release folder. A database backup is taken, migrations run, the current-release link is switched, and caches are rebuilt. Rollback is a link switch plus, if needed, a restore. Whether the host permits changing the domain's document root or symlinking it to `current/public` is **unverified** (Appendix A); a fallback layout with a thin `public_html` front is documented in phase 1.

Nothing is deployed to production, and the live site is not changed, without your explicit approval for that release.

### 5.5 Engineering standards

Migrations for every schema change. Environment variables for secrets, none in the repository. Pull-request review and a protected main branch. Tests with each feature: unit tests for actions, a permission test for every role and resource, workflow tests for each application type, accessibility checks on key pages, and a restore test. Static analysis (PHPStan) and a code style check in CI. Architecture decision records in `docs/adr/`. A developer handover document is a phase 1 deliverable and is updated each phase.

### 5.6 API structure

The application is the primary interface; there is no separate single-page client. A small, versioned JSON interface (`/api/v1`) is added where it has a clear user:

- Read-only public endpoints for programmes, events, publications and the help directory, so that a future mobile app or a partner site does not need a rebuild. Cached, rate-limited, no personal data.
- Inbound webhook endpoints for the payment provider, verified by signature and idempotent.
- A token-protected interface for a future learning system integration (section 11).
- No public write endpoints other than the forms on the site.

Controllers stay thin and call actions. API resources define exactly which fields are returned. The interface is documented in OpenAPI format when it ships.

---

## 6. Administration dashboard architecture

### 6.1 Principle

The dashboard is the product. Every item the brief lists must be creatable, editable, publishable, archivable, reviewable or approvable through it where that action applies, and each module's screens ship in the same phase as the module. Statistics are computed from real records and never typed in.

### 6.2 Navigation and modules

Modules appear only to people with a permission that covers them. The 20 modules in the brief are grouped for the interface, without changing their names:

| Group | Modules |
|---|---|
| Overview | Overview |
| People | User Management; Membership Management; Volunteer Management; Application Management |
| Work | Programmes; Events; Chapters; Partnerships |
| Learning and research | Learning and Courses; Certificates; Research and Publications |
| Website | Website and Content Management; Media Library |
| Money | Donations and Finance |
| Insight | Reports and Monitoring; Notifications |
| System | Roles and Permissions; System Settings; Audit Logs |

The Overview page is a queue first and a statistics page second: what is waiting for the signed-in person (applications to review, information requests due, content scheduled, submissions awaiting an editor), then a handful of figures drawn from live records, with the date the figure was computed. Small counts are shown as "fewer than 5" where a number could identify someone.

### 6.3 Dashboard construction

- Filament resources are thin. Each resource lists, filters, creates and edits through the module's actions. If Filament were replaced one day, the modules and database would not change.
- Every sensitive action (approve, reject, export, role change, delete, publish a policy, view a restricted record) writes to the audit log with the actor, record, reason where required, and time.
- Destructive actions are archive-first. Hard deletion is limited to retention jobs and to a Super Administrator, with a reason.
- Bulk actions exist where they save real work (assign reviewer, send notice, export) and are permission-checked per record.
- No auto-refreshing widgets. Filament's polling would consume the 20-request limit, so polling is switched off and widgets refresh on demand.
- Reports run as queued jobs and arrive as a downloadable file or an in-dashboard result, never as a long web request.
- The dashboard is responsive. Essential tasks (review an application, approve, reply, publish a news item) work on a phone. Heavy tasks (form builder, bulk edit, permission matrix) are designed for desktop and degrade gracefully.
- Accessibility is a requirement, not an assumption. Filament has not been verified against WCAG 2.2 AA for this use, so an audit of the screens is scheduled at the end of phase 1 and the findings are fixed or documented (SECURITY.md section 11 and Appendix B).

### 6.4 The content management system

The CMS lives in the dashboard as the Website group. It delivers the brief's section 5 in full.

| Capability | Design |
|---|---|
| Pages | Title, URL path, parent, template, blocks, status (draft, in review, scheduled, published, archived), visibility (public, signed-in, role-limited), SEO and sharing metadata. |
| Blocks | A controlled set: heading, rich text, image with caption and required alternative text, callout, call to action, programme list, news list, event list, publication list, pillar cards, document list, accordion, quotation, embedded form, help-now panel. Editors compose pages from blocks. New block types are code, but routine pages never need them. |
| Drafts and revisions | Every save creates a revision. Restore any earlier version. Compare two versions. |
| Preview | A signed, time-limited link shows a draft exactly as it will appear, on desktop, tablet and phone widths. |
| Review | Optional approval step by role, matching document 21 (public statements require approval). A policy-category page cannot be published without a second person. |
| Scheduling | Publish and unpublish at set times, run by the scheduler. |
| Navigation | Main menu, header utilities, footer, and per-section menus are data, editable by drag and order, with visibility rules. A broken link check runs weekly. |
| Homepage | Ordered, switchable sections that use the same blocks and reference real records (featured programmes, featured research, news, events). |
| News and announcements | Articles with category, tags, authors, dates, featured flag, archive and an announcement type that can expire. |
| Documents and reports | Uploaded with title, type, date, version and accessibility status (document 20). Annual reports and policy documents are versioned and the old versions stay available. |
| Media library | Section 7.4. |
| SEO | Title, description, canonical URL, Open Graph image, structured data for the organisation, events and publications, a generated XML sitemap, redirects when a URL changes. |
| Language | The schema allows translated versions of pages with a fallback. Which languages launch is a content decision (section 14). |

Rich text is sanitised on save and again on output. Editors cannot insert scripts, raw HTML or third-party embeds without a Super Administrator's approval.

### 6.5 Roles and permissions screens

Roles are data. A Super Administrator creates a role by ticking permissions from a list, names it, and assigns it to a user with an optional scope (a chapter, a programme) and an optional end date. The permission list itself is defined in code, because a permission only means something if the code enforces it. The brief's requirement that SAYMHA can "create, modify and assign permissions without changing application code" is met for roles and assignments; a brand-new kind of protected action needs a small code change that adds its permission. A permission matrix screen shows who can do what, and a "view as" check lets an administrator confirm a role's effect without impersonating a person.

---

## 7. Public website architecture

### 7.1 Site map

The structure follows the brief's section 4 exactly and adds no pages the brief does not name, except those the policies require.

| Area | Pages |
|---|---|
| Header utilities | Log In, Sign Up, Get Help, Support SAYMHA |
| Home | Configurable sections as listed in the brief |
| About SAYMHA | Who We Are; Vision and Mission; Organisational Mandate; Principles and Values; Our Approach; Governance; Policies and Institutional Documents |
| Our Work | One page per strategic pillar (five), each with purpose, relevance, areas of focus, related programmes, resources, and ways to engage |
| Programmes | Searchable directory with the seven initial categories; clear labels for ongoing programmes, temporary projects, campaigns and events |
| Learning and Research | Centre overview; Certificate Courses; Open Learning Initiative; Volunteer Learning Pathway; Institutional Training; Professional Development; Research Library; Submit Research; Research Showcase; Working Paper Series; Research Briefs; Research Opportunities; Research Events; Research Network |
| Participation | Membership; Volunteering; Youth Participation; Opportunities Hub |
| Chapters | Directory; Provincial Chapters; Establish a Chapter; Join a Chapter; Guidelines; Activities and Announcements |
| Partnerships | Partner with SAYMHA; Schools and Educational Institutions; Academic and Research Collaboration; Institutional Training; Programme Collaboration |
| Supporting | News and Media; Contact; Sponsor a Child; Get Help; Privacy Policy; POPIA and Data Protection; Terms of Use; Accessibility Statement; Safeguarding Policy; Complaints Procedure; Governance and Institutional Documents; Annual Reports |

Rules carried from the brief and the policies:

- Governance pages show only what actually exists. The template has no placeholder board, no invented titles and no invented bodies. If a fact is not entered in the CMS, the page says nothing about it.
- The 22 policy documents already written are published as downloadable PDFs and as accessible HTML pages. The Privacy Policy, Safeguarding Policy and Complaints Procedure pages are driven by documents 10, 07 and 19.
- No statistics, partner names, logos, testimonials or reach figures appear unless a record in the platform supports them. Placeholders in the CMS are visibly marked "not yet provided" in the dashboard and never reach the public site.
- Contact details, addresses and registration numbers are fields in System Settings, empty until you provide them. Pages that need them are not publishable while they are empty.

### 7.2 Help now and the crisis banner

Implemented as a core feature, not a page. A banner on every public page, including error pages, with a link to Help now; a statement that SAYMHA is not a crisis service and its channels are not monitored at all hours; a quick-exit control; a Help now page grouped by need. The entries come from a managed directory (organisation, service, area, verified by, verified on, source link), editable only by people with the permission, each flagged when older than six months. **No telephone number is seeded from memory. The directory is empty until a named person verifies each entry against the organisation's own site, as document 8 requires.** The page works without scripts and is cached on the device for offline use. It needs no account.

### 7.3 Performance and low-data design

Server-rendered HTML, one stylesheet, scripts only where they add value, images in modern formats with fixed dimensions, fonts self-hosted (Montserrat and Source Sans 3, two weights each, no third-party font requests), no tracking scripts, no chat widgets. A page-weight budget from the Digital Readiness Plan (its Appendix D) is enforced in CI. The site is tested on a low-cost Android phone on a throttled connection, as the audience requires.

### 7.4 Media library

One library for images, PDFs, reports, learning resources, publications, logos and other approved types. Controls: an allow-list of file types, a size limit per type, content-type checks that do not trust the file extension, random stored names, EXIF location data stripped from images, a fixed small set of image sizes (to protect the inode limit), required alternative text on images used in content, a consent record link for any image of a person (documents 7 and 21), public and private storage kept apart (private files are served only through an authenticated route), and a usage view showing where a file appears before it can be deleted. Total storage and file count are shown in System Settings with a warning threshold.

### 7.5 Forms

Contact, enquiry and partnership forms are built with the same form engine as applications (section 9). Institutional representatives can submit a partnership enquiry without an account; the enquiry becomes a record in Partnerships for review. Spam control uses a honeypot field, a time check, per-address rate limits and, if abuse appears, a challenge from a service chosen after a privacy review. There are no free-text forms for under-18s on the site (plan rule).

### 7.6 Design direction

See Appendix B. In short: one token set from the brand system, three surfaces with different density, an editorial institutional tone for the public site, a calm and plain portal, and a dense, legible dashboard. No visuals are proposed in Phase 0; a short design exploration with two or three directions precedes the phase 1 build, so that you choose the look before it is coded.

---

## 8. Accounts, relationships and permissions

### 8.1 One account, many separate standings

The central rule: an account is only an identity. Registering does not make anyone a member, volunteer, learner, researcher, representative or administrator. Each of those is a separate record that can be created only by an approved application (or, for administrators, by a Super Administrator's assignment), and each can end independently.

```mermaid
flowchart LR
  U["User account<br/>identity only"] --> P["Profile<br/>name, contact, language"]
  U --> A1["Application"]
  A1 -->|"human approval"| M["Membership record"]
  A1 -->|"human approval"| V["Volunteer record"]
  A1 -->|"human approval"| R["Researcher record"]
  A1 -->|"human approval"| C["Chapter representative"]
  A1 -->|"human approval"| I["Institutional representative"]
  U --> E["Enrolments<br/>(learner standing is earned by enrolling)"]
  U --> RA["Role assignments<br/>(staff, scoped, time-limited)"]
```

In the database this is enforced, not merely intended: each standing table has a required foreign key to the approved application that created it, and a check that the application was decided by a person. Nothing automated can approve (section 9.3).

### 8.2 Accounts and age

- First release: accounts for people aged 18 and over only. Registration asks for date of birth or a declaration of age, and does not proceed for under-18s, who are directed to a guardian-assisted route handled by staff.
- Youth members and learners under 18 exist as adult-managed records with guardian consent, as the Constitution and the safeguarding policy provide (section 3.3).
- The age rule is a setting, so a later release can change it after the Board and the Safeguarding Lead agree.

### 8.3 Sign-in and sessions

Email and password with email verification; sign-out; password reset by emailed one-time link; account settings; a list of active sessions that the user can end. Staff must use a second factor (an authenticator app) and have shorter session lifetimes and idle timeouts. Recovery codes are issued, and lost-device recovery is a documented administrator procedure with a second approver. Sign-in is rate-limited per account and per address. Social sign-in is not offered at launch because each provider is another processor of personal data.

### 8.4 Roles

The brief's administrative roles are seeded as starting templates, not as a statement about SAYMHA's leadership: Super Administrator, Website Administrator, Content Editor, Programme Coordinator, Volunteer Coordinator, Membership Administrator, Learning Administrator, Research Editor, Chapter Administrator, Finance Administrator, Partnership Administrator, Reviewer. The roles from the Digital Readiness Plan's Appendix B (Safeguarding Lead and deputy, Information Officer, Communications, and so on) are added as templates for you to switch on. Every template can be edited. The user-facing standings (Learner, Member, Volunteer, Researcher, Chapter Representative, Institutional Representative) carry their own small permission sets that apply to the person's own records.

### 8.5 How a permission is checked

A permission has a name (for example `applications.review`), a scope type (global, chapter, programme, own) and, for assignments, a scope id and optional start and end dates. A check is made in three layers:

1. The module's policy asks whether the person holds the permission for that record's scope.
2. A global query scope on each protected model filters lists so a person cannot even enumerate what they may not see (a chapter administrator's queries return only their chapter).
3. The audit log records every permitted sensitive action and every refusal on a restricted record.

Special rules built into policies, not left to configuration:

- A person never reviews or decides their own application, and never reviews an application from someone declared in their conflict-of-interest register (document 5).
- Administrators manage accounts without reading restricted records. Finance sees payments and no learner data. A Researcher sees only data released under an ethics approval. The Safeguarding Lead's reference list is separate from general administration.
- "Users must only be able to access their own records unless explicitly granted more" is the default: a policy denies when it has no rule.
- Reviewer accounts for people outside SAYMHA (external academic reviewers) see only the single submission assigned to them, with author identity hidden when the review is blind.

The permission matrix is a test fixture. The build fails if any role-by-resource cell differs from the approved matrix.

### 8.6 My SAYMHA

A person's portal lists only modules that apply: My Profile, My Applications, Notifications and Account Settings for everyone; My Membership, My Volunteering, My Learning, My Certificates, My Research, My Chapter and My Events appear when the person has that standing or those records. The portal contains no administration functions and no other person's data.

---

## 9. Application engine and workflows

### 9.1 One reusable engine

Membership, volunteering, employment and internship, programme participation, chapter establishment, research submission, fellowship, awards and other opportunities all use the same engine. An administrator defines an **application type** that points to a form, a workflow, and the record that approval creates (or nothing, for a plain enquiry). New opportunities are configuration.

### 9.2 Forms

Form definitions are versioned and become immutable once an application uses them, so a submitted answer is always read against the questions that were asked. Field types: short text, long text, email, telephone, date, dropdown, multiple selection, single choice, file upload, checkbox, consent declaration. Each field can be required, carry instructions, an eligibility rule that stops the applicant with a plain explanation, and a condition that shows it only when an earlier answer matches. Supporting-document requirements are fields. Consent declarations store the exact wording version shown. Forms render on the server and work without scripts; conditional questions use a server round-trip when scripts are off.

### 9.3 Workflow

Stages are configured per application type. The standard path follows the brief: create, submit, automatic reference number, confirmation, administrative review, reviewer assignment, internal notes, scored assessment against criteria, request for more information, decision, notification, history and retention. Rules that never depend on configuration:

- **Approval and rejection require a named human.** The decision record has a required user, a time and a reason, and no scheduled job, import or integration may write one. A test enforces this.
- Every stage change, note, score and decision is stored in an append-only history and mirrored to the audit log.
- Internal notes are never visible to the applicant. Messages to the applicant go through a request-for-information step and the notification system.
- Applicants see their own status, outstanding requests and decision at any time.
- Retention follows the application type's retention class (document 22); declined applications are removed or reduced on schedule.

### 9.4 Research submissions

Intake is an application type. After acceptance for editorial review, the Research module takes over with its own specialist workflow: editor assignment, reviewer assignment, optional blind review (a database view hides author fields from reviewers), revision rounds, editorial decision, publication status, and creation of a Research Library or Working Paper entry on acceptance. An academic journal is not built. If SAYMHA later has the editorial governance for one, Open Journal Systems is the sensible separate system (section 11).

### 9.5 Volunteer lifecycle

The twelve steps in the brief map to stages, records and automatic tasks. On approval, the Volunteering module creates the volunteer record in the status "approved, not yet placed" and assigns the mandatory learning, the free course "SAYMHA Volunteer Induction and Organisational Practice", plus role-specific learning such as safeguarding. A placement into any role involving children cannot be saved until the checklist is complete: the induction course passed, the safeguarding course passed where required, screening recorded as a status with date and verifier (not the content of any report), supervisor named, and a placement approver recorded. **Completing training never replaces screening or supervision.** The checklist treats each as a separate gate. Screening follows document 7 (registers named there) and is held as status only.

---

## 10. Hosting compatibility assessment

### 10.1 Matrix

| Component | Runs on existing cPanel hosting? | Notes |
|---|---|---|
| Laravel application, Filament dashboard, My SAYMHA, CMS | Yes, subject to PHP 8.3 | The first check in Appendix A. |
| Public page cache | Yes | File cache served by LiteSpeed. |
| MariaDB core and audit databases | Yes | Four of ten databases used. |
| Scheduled jobs and queue processing | Yes, from cron | Minimum interval to be verified. A one-minute interval is the design target; five minutes is tolerable if that is the minimum. |
| File storage and media library | Yes | Inode limit managed. |
| Certificates as PDFs with QR codes | Yes | Generated in the queue with a PHP PDF library. |
| Reports and exports | Yes | Queued, run off-peak. |
| Email sending | Not recommended | Shared hosting limits and reputation make delivery unreliable. Use an email service (section 12). |
| Payments | External | Hosted checkout and webhooks. |
| Moodle | No | Needs more memory and processes than the account offers beside the application. |
| Nextcloud, BookStack, Vikunja, LimeSurvey, Activepieces, Documenso, Umami, Open Journal Systems | No | Each needs its own database and process. Several need Node or a persistent service. Not needed at launch. |
| CiviCRM | Technically possible, rejected on design grounds | Section 11. |
| Antivirus scanning of uploads | Partly | The host's malware scanning protects the account. The application also checks file types and strips active content. A dedicated scanner would need a VPS. |
| Search engine (Meilisearch and similar) | No | Full-text search in MariaDB is used. |
| Real-time features (live chat, websockets) | No | Not required. |

### 10.2 Why queues from cron are acceptable

Laravel's `queue:work --stop-when-empty` called by cron processes whatever is waiting and exits. The delay between an action and its email or certificate is up to the cron interval, which is acceptable for notifications and certificates. It is not acceptable for anything the user waits on, so those run in the request (small jobs) or show a "we are preparing this" status.

### 10.3 Phased hosting strategy

| Stage | Hosting | Trigger to move on |
|---|---|---|
| 1. Launch | Existing cPanel package | |
| 2. Upgrade within cPanel | A higher shared plan or a managed cPanel virtual machine from the same provider (advertised from R2,999 a month for a four-core, 16 GB machine; shown as an upper bound only) | Sustained CPU or entry-process limit warnings; inode or storage pressure; more than about 10 concurrent staff users. |
| 3. VPS | A self-managed or managed VPS, with the application moved unchanged | A learning system, a search service or background daemons are wanted; the shared package cannot be tuned further. The provider advertises entry VPS plans from R209 a month; suitability for this workload is **unverified**. |

The application is written so that stage 1 to 3 moves are a deployment change, not a rewrite. Nothing in the code depends on shared-hosting peculiarities except the cron-driven queue, which also works on a VPS.

---

## 11. Specialist systems: Moodle, CiviCRM and the rest

Rule from the brief: one system is authoritative for each category of record; Core integrates rather than duplicates. The decisions below apply that rule.

### 11.1 Moodle

| Question | Finding |
|---|---|
| Can it run on the existing hosting? | Moodle's own documentation gives 512 MB of memory as a minimum and recommends 1 GB or more, with 5 GB of disk as a realistic minimum. The whole account has 2 GB and 20 simultaneous requests, shared with the main application. Technically possible for a handful of learners; not dependable beside the platform, and a poor experience under a cohort. |
| What would it duplicate? | Accounts, enrolments, grades, completions, certificates. Unless the platform becomes a client and Moodle the authority for all learning records, there are two sources of truth. |
| What does the course portfolio need? | Eight short courses of 6 to 20 hours; lessons, quizzes, a 70 percent pass mark, progress, certificates with verification, two free open collections. This is within reach of a lean native module. |
| What would Moodle add? | Question banks, SCORM and H5P content, a gradebook, forums, badges, a mobile app, a mature accessibility record for its core themes. Valuable when the catalogue and cohorts grow, or when third-party content is licensed. |

**Recommendation.** Build a lean Learning module inside Core for phase 3: course catalogue, lessons made of blocks, quizzes with configurable pass marks and attempt rules, progress, enrolment (free and paid), certificates with unique references and QR verification, feedback. Define a `LearningProvider` interface so that the rest of the platform asks "is this person enrolled, how far, did they pass" without caring which system answers. Review in phase 5 against these triggers for adding Moodle on its own server with single sign-on: more than about 25 courses; a need for SCORM or H5P; cohorts above about 150 concurrent learners; or a partner who requires Moodle. If adopted, Moodle becomes the authority for lesson content and grades, and Core keeps enrolment intent, payments, certificates and the learner's standing, receiving completion events by an authenticated interface. **Phase 3 includes the Moodle integration assessment the brief asks for as a written decision, not an installation.**

### 11.2 CiviCRM

CiviCRM would supply contacts, memberships and contributions. It is rejected for these reasons: it brings its own contact, user and permission model that would compete with Core's single account system; SAYMHA's application engine, volunteer lifecycle, consent records and chapter scoping would have to be built around it or inside it; it is heavy for this hosting (not benchmarked here); and its data would still have to be reconciled with course payments, events and applications. Core implements contacts, membership and donations directly. Exports are shaped so that a later move to CiviCRM, if SAYMHA's fundraising ever warrants it, is a data migration.

### 11.3 The other systems named in the brief

| System | Purpose | Decision |
|---|---|---|
| Nextcloud | Internal file collaboration | Not on this hosting. Staff use the workspace chosen under plan decision 4. Documents that belong to a record (agreements, reports) are attached to the record in Core. |
| BookStack | Procedures and documentation | Not at launch. Procedures live in the policy suite and in repository documentation. Revisit at phase 5. |
| Vikunja | Task management | Not needed. Core creates tasks only where a workflow needs them (a reviewer to act, a training to complete). |
| LimeSurvey | Surveys and research instruments | Separate system, separate server, only if a research project needs it, under its own ethics approval. Core stores the study record and the link, not the responses. |
| Umami | Privacy-conscious analytics | Not on this hosting. Phase 1 uses the host's own visitor statistics where enabled and first-party aggregate counts that set no cookies. A hosted or self-hosted Umami can be added later (plan decision 7). |
| Activepieces | Workflow automation | Deferred to phase 5. Core's events and queued jobs cover the first workflows. |
| Open Journal Systems | Academic journal | Only after editorial governance exists (the brief says so). Separate system. |
| Documenso | Electronic signatures | Deferred. Agreements are uploaded as signed PDFs against the partnership record until then. |

---

## 12. External services and integrations

Every external service is a processor of personal data or a dependency, so each is recorded in the processor register that the Information Officer owns (plan task J9), with data location, sub-processors, breach notification and exit terms. None is selected or contacted in Phase 0.

| Need | Options to evaluate | Selection criteria | Notes |
|---|---|---|---|
| Email delivery | A transactional email service with an HTTPS or SMTP interface; a South African provider if one fits | Data location and terms; deliverability to South African mailbox providers; domain authentication (SPF, DKIM, DMARC); volume pricing; bounce and complaint handling | Staff mailboxes stay with the workspace chosen under plan decision 4. System mail never contains sensitive detail; it links to the portal (document 21). Not a monitored crisis channel. |
| Payments | **Paystack, chosen by the founder on 9 December 2026 (account already held).** Provider adapter sits behind a `PaymentGateway` interface so another can be added later | Hosted checkout so card data never touches SAYMHA; webhook verification; refunds; settlement and fees | Paystack's documentation lists South African support for cards, EFT and Capitec Pay in ZAR, and webhook events including subscription events. **Still to confirm with Paystack:** the fee schedule for SAYMHA's account (figures seen elsewhere were third-party and are only indicative), recurring-payment terms for monthly sponsorship, any restrictions on non-profit or donation use, and the account's verification status. Building and going live remain in phase 4 behind gate G5 unless you ask for them earlier. |
| Off-site backup | An object storage service in South Africa or another encrypted location | Encryption before upload with keys SAYMHA holds; location; cost; versioning | Encrypted so that the provider holds nothing readable. POPIA section 72 is considered if the location is abroad. |
| Domain and DNS | The existing registrar and DNS | Control by two named people | Plan workstream B covers records. |
| Uptime and error monitoring | A free external uptime check; error logs in the application, with email alert | No personal data in alerts | A heartbeat from the scheduler confirms cron is alive. |
| Spam and abuse | In-application first | A challenge service only if needed, after a privacy review | |
| Analytics | See 11.3 | Cookie-free, aggregate | |
| Identity checks, SMS, WhatsApp | None | | Not required. Messaging channels carry safeguarding and consent obligations (document 21). |
| Learning system | Later, see 11.1 | | |
| E-signature | Later, see 11.3 | | |

Integration style: each external service sits behind an interface in the module that uses it, is configured by environment variables, and has a fake implementation for tests, so a provider can be replaced without touching business rules.

---

## 13. Complexity, operating costs and scaling triggers

### 13.1 Sizing assumptions (to be corrected by you)

At most about 10 staff users; about 5,000 registered accounts and 500 simultaneous visitors at an event peak within two years; a few thousand pages views a day on average; media under 10 GB. These are my planning figures, not facts about SAYMHA.

### 13.2 Technical complexity by module

| Module | Complexity | Reason |
|---|---|---|
| Identity, roles, permissions | High | Scoped permissions, two-factor, tests for the full matrix. The security backbone. |
| Content and media | Medium | Block editor, preview, scheduling, cache invalidation. |
| Application engine | High | Versioned forms, conditional logic, configurable workflow, reviews, immutability. |
| Membership, volunteering | Medium | Built on the engine. The volunteer gating checklist needs care. |
| Programmes | Medium | Many fields, indicators, budgets. |
| Learning and certificates | High | Quizzes, progress, paid enrolment, certificate verification. |
| Research | High | Editorial workflow with blind review. |
| Chapters, partnerships, events | Medium | Records and workflows, scoped permissions for chapters. |
| Finance and payments | High | Webhooks, idempotency, receipts, refunds, reconciliation. Money is unforgiving. |
| Notifications | Medium | Templates, preferences, throttling. |
| Reporting | Medium to high | Correct definitions, small-number suppression, exports. |
| Audit | Low to medium | Simple, but must be right. |

### 13.3 Operating costs

All amounts in rand, monthly unless stated. Source notes in the right column.

| Item | Estimate | Basis |
|---|---|---|
| Hosting (existing package) | R109 | Advertised list price. Renewal price unverified. |
| Domain | Included or small | The provider advertises a free domain registration with hosting; renewal unverified. |
| Email delivery | R0 to R400 | Free tiers or small plans cover low volumes. Unverified until a provider is chosen. |
| Off-site backup storage | R20 to R150 | Small encrypted archives. Estimate. |
| Uptime monitoring | R0 | Free tiers. |
| Payment fees | A share of each transaction | See section 12. Not a fixed cost. |
| Analytics | R0 to R250 | Optional, later. |
| External security review | One-off, quote needed | Plan decision 11. |
| **Recurring total before VPS** | **about R150 to R900 a month** | Plus payment fees. |
| VPS, if triggered | From R209 for a very small machine; realistic for Laravel alone R400 to R1,000; with Moodle R800 to R2,000 | Entry price is advertised; the other two ranges are my estimates and need quotes. |

The larger cost is people. Build effort, for one experienced Laravel developer, is roughly: phase 1, 10 to 14 weeks; phase 2, 10 to 14; phase 3, 12 to 16; phase 4, 12 to 16; phase 5, open. Around 55 to 75 person-weeks for phases 1 to 4, with a margin of about 40 percent either way. After launch, expect two to four days a month for updates, backups, review of logs and small fixes. Founder time is also a cost: content, decisions, testing and the verification of crisis directory entries are yours or your team's, and they set the pace as much as the code does.

### 13.4 When to scale

| Signal | Action |
|---|---|
| The host reports entry-process or CPU limits more than occasionally | Tune caching; then upgrade within the provider. |
| Inodes above 70 percent | Prune derivatives, move old media to archive storage. |
| Queue delays beyond the cron interval for important work | Move to a VPS with a persistent worker. |
| A learning system, search service or analytics server is wanted | Add a VPS for it; keep Core where it is. |
| Staff above about 10 concurrent or learners above about 150 concurrent | Move Core to a VPS or managed virtual machine. |

---

## 14. Assumptions in the brief that need clarification

You asked for only the questions that matter. These are grouped by how much they affect the build. None blocks approval of the architecture; items marked * should be answered before the phase named.

### Before phase 1

1. *Hosting facts.* The brief lists the package as shared hosting with "up to 10 MySQL databases" and "approximately 1 CPU core". The provider's page matches its entry package with 20 simultaneous requests and 300,000 files. Please confirm that is your plan, and that you are content for me to check PHP 8.3 and cron (Appendix A), or give me access.
2. *Languages at launch.* The brief does not say. The plan suggested English plus two languages that someone can review. The build supports more than one language but each adds review work.
3. *Contact details, address, registration numbers, tagline.* Not provided and not invented. The brand system lists them as not yet defined. The site cannot publish pages that need them until they exist.
4. *Domain and DNS control.* Who holds the registrar login, and are there two named people?
5. *Existing live site.* The brief says not to modify "the live website". Is there one, on which address, and should it be replaced at launch or kept until the new site is ready?

### Before phase 2

6. *Membership categories.* The brief says "where established". The Constitution (document 02) proposes founding, full, youth and honorary members, and says it is a proposal pending adoption and legal review. Should the platform be seeded with those four categories, marked as provisional? Are there fees, expiry dates or renewals?
7. *Who may apply, at what age.* May under-18s apply to anything in phase 2? Recommended: no, except through a guardian-assisted route handled by staff (decision 3).
8. *Is "Learner" an approved relationship or simply someone who enrolled?* The brief lists it among approved roles. I have treated it as earned by enrolling, with no approval step, unless a course requires approval (such as institutional training).
9. *Member directory.* The brief asks for one "with appropriate privacy controls". I propose opt-in only, showing name and chapter, never contact details by default. Is that acceptable?
10. *Volunteer screening detail.* Document 7 names the registers. The platform will record only "screened, date, by whom, result status". Confirm that this is all the platform should hold.
11. *Employment and internship applications.* Employment records are sensitive. Should phase 2 handle only the application, with no personnel records beyond a decision?
12. *Who staffs the dashboard in practice?* How many staff, and which of the twelve roles will exist in reality? I will seed all as templates.
13. *Maintainer.* Decision 6.

### Before phase 3

14. *Courses.* Fees, durations, a 70 percent pass mark and the free courses are marked "proposed" in the brief and "must be reviewed before launch". The platform will treat all as editable data. Questions: attempts allowed per assessment? Refunds? Bursaries or discount codes? Who writes the course content, and in what format?
15. *Certificates.* They will be described as SAYMHA-issued institutional certificates and will not imply SAQA or NQF accreditation. What should the public verification page display: the holder's name, course and date, or only a "valid, not revoked" answer with the holder's permission to show their name?
16. *Open Learning Initiative.* The brief says it has exactly two collections. I will seed those two and make a third require a Super Administrator. Is that the intended meaning?
17. *Research copyright and licensing.* Which licence applies to SAYMHA publications? What agreement do authors accept on submission? The platform can store whichever you choose; it cannot decide for you.
18. *Research ethics.* Which submissions need an ethics approval reference, and who checks it? Document 11 is the framework.
19. *Research Network directory.* Opt-in with consent, as the brief says. Confirm.

### Before phase 4

20. *Sponsor a Child.* What does a contribution fund? Is it a monthly or once-off amount? Is a child "sponsored" in any sense, or does a pool of contributions fund a programme? Are sponsors told anything about a child? My recommendation is a pooled-funding design with no child profiles, no sponsor-to-child contact, and no records about children in the finance module. Nothing is built until you define this (decision 5).
21. *Financial scope.* The brief lists reconciliation and financial reporting. I plan the module as transaction, donation and payment records with reconciliation against the provider's settlement reports and export to your accountant, not a general ledger or an accounting package. Programme budgets and expenditure are tracked at a project level. Is that the intended scope?
22. *Tax receipts and VAT.* Whether SAYMHA issues donation receipts that carry tax treatment, or charges VAT on courses, depends on registrations that are outside this project. The platform will make receipt wording and tax lines configurable, off by default, and will not assert a status SAYMHA has not confirmed.
23. *Events.* Are paid events planned? Is there an online-event link that only registered attendees may see?
24. *Chapters.* Must a chapter member also be a SAYMHA member? Document 15 describes membership of a chapter, but the relationship to national membership is not explicit.

### General

25. *Analytics.* Cookie-free and aggregate is my default. Confirm the plan's decision 7.
26. *Data retention.* Document 22 sets classes. The platform will apply them. Who has authority to approve a deletion run?
27. *Backups.* Acceptable recovery targets (how much data, how quickly)? My proposal is the loss of no more than one day of records and recovery within two working days, which fits the daily backups and the cron design.
28. *Sizing assumptions in 13.1.* Please correct any that are far off.

---

## 15. Architecture decisions at a glance

| # | Decision | Status |
|---|---|---|
| ADR-01 | Laravel 13 on PHP 8.3 or later | Proposed, pending the PHP check |
| ADR-02 | Filament as interface layer only | Proposed |
| ADR-03 | Modular monolith with enforced boundaries | Proposed |
| ADR-04 | MariaDB, four databases, audit in a separate insert-only database | Proposed |
| ADR-05 | Application-level access control with a full permission test matrix, in place of database row-level security | Proposed, trade-off stated in section 3.1 |
| ADR-06 | Cached public pages, cookie-free | Proposed |
| ADR-07 | Queues and scheduler from cron | Proposed, pending interval check |
| ADR-08 | Native lean Learning module with a provider interface; Moodle only later and separate | Proposed |
| ADR-09 | No CiviCRM; contacts, membership and donations in Core | Proposed |
| ADR-10 | No safeguarding case content in the platform | Proposed |
| ADR-11 | No under-18 accounts in release one | Proposed, matches plan decision 2 |
| ADR-12 | Hosted payment checkout only; gateway behind an interface | Proposed |
| ADR-13 | External email service; staging with synthetic data only | Proposed |
| ADR-14 | Staged hosting path: cPanel, then larger cPanel or VPS | Proposed |

---

## Appendix A. Host verification checklist

To be run once, read-only, by me over SSH if you give access, or by you or the provider's support. It changes nothing.

1. In cPanel, "Select PHP Version": is 8.3 or 8.4 selectable? Are these extensions enabled: bcmath, ctype, curl, dom, fileinfo, gd or imagick, intl, mbstring, openssl, pdo_mysql, sodium, tokenizer, xml, zip, opcache?
2. Command line: `php -v` (the command-line version should match), `composer --version` (if absent, the plan is to run Composer in CI and ship the `vendor` folder), `git --version`.
3. Cron: what is the smallest interval cPanel accepts? Can cron call the PHP command line?
4. Hashing: does `php -r "echo defined('PASSWORD_ARGON2ID') ? 'argon2id' : 'no';"` print argon2id?
5. Document root: can the main domain and each subdomain point to a folder of your choice, such as `current/public`? Can subdomains `my`, `admin` and `staging` be created?
6. Outbound connections: can the host reach an external HTTPS address (needed for email and payments)?
7. Limits in practice: the memory limit and maximum execution time for web and command-line PHP; maximum upload size.
8. Disk: current inode count in cPanel, and whether mailboxes count toward it.
9. Backups: retention length, restore procedure, restore time, and who can trigger it.
10. Terms: hosting data location in the terms of service, renewal price, and acceptable use of cron and resources.
11. Two-factor for cPanel itself: enabled on the account, with two named holders.

Results are recorded in `docs/host-verification.md` with the date and who checked.

## Appendix B. Design direction for the three surfaces

This section records the intent only. No visual design has been produced, and nothing here replaces the exploration that comes first in phase 1.

**Shared system.** One set of design tokens from the brand system: Deep Forest #0F3300 for dark grounds and text, Leaf Green #298600 for actions and links on light grounds (4.66 to 1 on white, passes AA for body text), Cream #FFF8EC as the light ground, Sun Orange #FCA20C for logo, graphic accents and large display on dark grounds only (it fails contrast on white and must never carry text there), Ink #111111 for body text. Montserrat Bold or ExtraBold for headings and buttons, Source Sans 3 for body, both self-hosted. Minimum body size 16 px, line length under 70 characters, focus outlines that are always visible, touch targets of at least 44 px, reduced-motion respected, no motion that is not triggered by the person. WCAG 2.2 AA is the build standard, tested with automated checks and with manual keyboard and screen reader passes.

**Public website: serious, welcoming, institutional.** The tone of a research institution that works with young people, not of a charity appeal. Reading comes first: strong typographic hierarchy, generous measure, tables and structure used where the content is structured. The home page opens with a plain statement of what SAYMHA is and where to get help, not with a stock-photo banner, a counter or a row of identical cards. Photographs appear only with image-specific consent and meaningful alternative text. No statistics, partner logos or testimonials appear until real records support them. The five pillars and the Centre for Learning and Research are the structure of the site and are given distinct treatments, since they are what the organisation actually is.

**My SAYMHA: simple.** A short list of things the person can do now, a clear status for each application, and nothing else. Plain language, one primary action per screen, no clutter, the same crisis banner.

**Administration dashboard: efficient and legible.** Denser than the public site, quieter in colour, a queue-first overview, consistent patterns for list, filter, review and approve, visible status labels that never rely on colour alone, and a persistent indicator of which role and scope the person is acting under.

**Process.** At the start of phase 1 I will produce two or three short design directions for the public home page and the dashboard overview as clickable static pages for you to react to. Autistic and ADHD-friendly working applies to the build team's interface as well as the audience's: predictable layouts, no surprise changes, clear next actions.
