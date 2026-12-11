# Testing report

Automated: 227 tests, 227 passing (205 existing, 22 new in `tests/Feature/ProductExperienceTest.php`). Two existing tests were adjusted, not disabled: the course-count assertion now counts the original eight courses, and the content-completeness test now covers open courses and skips outline courses that have no lessons yet.

New tests cover: empty hub, published-only visibility, search and filters, automatic closing after deadline, archived hiding, apply-link safety (https only), per-call draft reuse, rejected links to unpublished records, editorial submission end to end with tracking, review permissions, acceptance creating no relationship, fellowship reviewer scope, ownership, chapters states, collections, cohorts, publications at true stage, demo command (labels, removal, production refusal), sitemap and heading checks.

Browser: layout run described in RESPONSIVE_DESIGN_AUDIT.md. **Not done:** clicking through the rail buttons and dialog in a real session, timing and Core Web Vitals, payment journeys, admin workflows for the new record types beyond the permission tests, and any check on the live host.
