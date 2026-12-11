# Product experience audit

Stage 1 finding, written before any redesign work. Base: branch `product-experience/transformation`, created from `security/comprehensive-hardening` (draft PR 12), which already contains `main` (PRs 5 to 10). It was based on PR 12 rather than `main` because PR 12 changes payments, sessions and two-factor code that this work also touches, so building on it avoids a later conflict. Nothing has been pushed.

## What exists (verified by reading the repository and running the suite)

- Laravel application at the repository root. 205 automated tests pass before any change (1,970 assertions).
- Public site: about 45 Blade pages. Home, About, five pillar pages, eight programme pages, eight course pages, Learning Centre, Certificate Courses, Open Learning Initiative, Research, Membership, Volunteer (three pages), Participation, Youth Participation, Partnerships, Chapters, Sponsor, Contact, policies, Events, Research Library, Search.
- Accounts: email and Google sign-in, email verification, staff two-factor, password reset.
- Application engine: configurable multi-step forms (`config/applications.php`) for membership, volunteer and research, with draft, submit, withdraw, review, information request, accept, decline, event history and private uploads.
- Volunteering: roles, hours, onboarding gate on the induction course, certificates.
- Learning: 8 courses, 41 lessons, 91 quiz questions, enrolments, lesson completion, quiz attempts with daily limits, certificates with public verification.
- Payments: Paystack for membership, course fees and sponsorship, with webhook handling and refunds.
- Admin: overview, users, applications, memberships, volunteers, learning, finance, enquiries, records (programme, chapter, partner, event), settings, audit log; permissions are role-based and enforced in controllers.
- Records table already stores DB-driven programmes, chapters, partners and events with a published state.

## Gaps against the brief

| Area | Finding |
|---|---|
| Opportunities | `/opportunities` is a static page that says no call is open. No data model, filters, search, detail pages or application link. |
| Editorial Office | Does not exist. The only submission type is a research submission with a PDF. No calls, no article, essay or book-chapter types, no tracking of editorial stages. |
| Fellowships and cohorts | Do not exist. |
| Open Learning | Page describes two collections in prose but courses are not assigned to them and the catalogue is one flat list. |
| Programmes | Eight static pages; no status, type, participation requirements or related opportunities. |
| Chapters | One static page. The chapter record type exists in admin but there is no directory that separates an established chapter from an opportunity to establish one. |
| Motion | One small script (55 lines): menu and skip link. No reveals, carousels, counters, reading progress or reduced-motion handling beyond browser defaults. |
| Home | Strong volunteer-first hero. No opportunity, publication or learning rails. |
| Documentation | No product documentation. |

## Conflicts between the brief and standing founder rules

1. The brief section 2.2 (leadership, governance, institutional information) is superseded by the correction at the end of the brief and by founder rules: no leadership, board, staff or governance content. Not built.
2. The brief asks for a "Member Login" navigation item and "Opportunities", "Partnerships" and "Support" at top level. The founder rule keeps four navigation groups and forbids the label "Get involved". Opportunities and Partnerships stay under Participation; Support stays under Participation as Sponsor.
3. Membership fee wording: the R180 amount is not shown on promotional pages. Kept.
4. Open Learning is described as free. Four of the eight existing courses carry fees (R450 to R650). Not changed; recorded in OUTSTANDING_WORK.md as a founder decision.
5. No helpline section. Kept.
