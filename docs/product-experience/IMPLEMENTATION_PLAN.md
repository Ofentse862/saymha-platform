# Implementation plan

Extend, do not rewrite. New content types reuse the existing `records` table and admin record editor; new application types reuse the application engine, so every pathway keeps one set of statuses, history, permissions and upload protections.

1. Foundation: new record types `opportunity`, `cohort`, `publication`; new application kinds `editorial` and `fellowship`; course collection column.
2. Demonstration data: one command, `php artisan saymha:demo`, refuses to run in production, marks every record as illustrative, shows an "Illustrative record" label on public pages, and can remove what it created.
3. Public: Opportunities Hub, detail pages, Editorial Office, Fellowships, Open Learning collections, Programmes and Chapters directories, home rails.
4. Application linkage: `/apply/{kind}?opportunity=ID` carries the opportunity into the application and its review screen.
5. Motion: one small script for reveals, counters, carousels and reading progress; CSS only otherwise; reduced-motion respected.
6. Portal and admin: dashboard shows new application kinds with status explanations; admin gains the new record types and review permissions.
7. Tests for each, full suite, browser checks at the required widths, then documentation that states only what was built.
