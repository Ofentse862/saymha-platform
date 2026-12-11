# Content architecture

Written content added: the Editorial Office page (types, guidelines, process), cohort process, chapter explanation, collection pages, application statuses, form sections for editorial and fellowship applications, and the demonstration records in `database/seeders/DemonstrationSeeder.php` (13 opportunities, 3 cohorts, 3 publications, 1 chapter, 2 accounts).

## Rules
- Founder wording rules kept: no personal names, registration details, addresses, office-bearers or placeholders; the R180 amount appears only where payment is explained.
- Demonstration records: all carry `illustrative = Yes`, show an "Illustrative record" label, and are created only by `php artisan saymha:demo` outside production. `php artisan saymha:demo --remove` deletes them and the `@demo.saymha.invalid` accounts. Dates are relative to the day of seeding, so re-run the command to refresh them.
- Production starts with no opportunities, cohorts or publications. The pages then show a useful empty state with the standing pathways rather than invented calls.
- The eight existing courses, 41 lessons and 91 questions are untouched, except that course 3 now carries the founder's title. Catalogue (founder list of 11 Dec): 16 paid Centre for Learning and Research courses with exact codes, titles and prices. Six map onto existing courses with content (CLR-YML to course 2, CLR-NDI to 3, CLR-ETP to 5, CLR-CYP to 6, CLR-PMA to 7, CLR-RMA to 8; prices already matched). Ten are new (CLR-GWR, SPR, MDA, GBL, YDP, PFR, EDR, YLG, SDM, YMP) and exist as outlines: description, objectives, three modules and six lesson summaries each, from `database/content/catalogue.json`.
- Courses 1 (induction) and 4 (safeguarding) are free foundation courses for volunteers, outside the CLR list.
- Open Learning is free and separate: Mind and Wellbeing (OL-MW1, OL-MW2) and Neurodiversity and Inclusion (OL-NI1, OL-NI2), four short outline courses I proposed (they are not from the founder's list and should be confirmed).
- Outline courses cannot be enrolled in or paid for until their first lesson is published, so nobody is charged for an unwritten course. This is a stage-appropriate state, not a finished product: 14 courses still need lesson bodies and assessments.
